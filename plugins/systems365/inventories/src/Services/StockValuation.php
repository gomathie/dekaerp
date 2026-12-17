<?php

namespace Systems365\Inventory\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Journal;
use Systems365\Account\Services\StockValuationEntry;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Models\Category;
use Systems365\Inventory\Models\CompanySetting;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\PluginManager\Package;

/**
 * Perpetual stock valuation, average cost (I1, docs/completed/inventory-plan.md
 * §6; user decisions 2026-12-01, build decisions I1-D1..D8).
 *
 * A company switched to perpetual gets one valuation layer and one journal
 * entry for every stock movement that crosses its own stock (an internal
 * location): receipts, deliveries, returns, count differences and scrap.
 * Movements between its own locations change nothing. Periodic companies (the
 * default, and every company without a settings row) are untouched: this
 * class returns before reading anything else.
 *
 * Postings (§6.1):
 *   receipt from a vendor      Dr Stock Valuation   Cr Stock Interim (Received)
 *   return to a vendor         Dr Stock Interim     Cr Stock Valuation
 *   delivery to a customer     Dr Cost of Goods     Cr Stock Valuation
 *   return from a customer     Dr Stock Valuation   Cr Cost of Goods
 *   count difference / scrap   against Cost of Goods (I1-D6)
 *
 * Cost: a receipt is valued at the move's purchase price (company currency,
 * product unit, OrderLine::getInventoryMovePriceUnit()), else the product's
 * cost; manufacturing output at the materials the order consumed (WF-3,
 * plan 13 D-WF-3); everything else at the current average. Each valued receipt
 * sets the product's `cost` to the new average (I1-D5), so reports that value
 * stock at cost stay right.
 *
 * Everything is read and written for the move's own company, scope-free,
 * whoever completes it (AGENTS.md: a listener runs under whoever acted).
 */
class StockValuation
{
    /**
     * Value the given completed moves. Safe to call twice for the same move:
     * a move already valued is skipped (and the unique key on move_id is the
     * database backstop).
     *
     * @param  iterable<Move>  $moves
     */
    public function recordDoneMoves(iterable $moves): void
    {
        foreach ($moves as $move) {
            $this->recordMove($move);
        }
    }

    public function recordMove(Move $move): ?ValuationLayer
    {
        if ($move->state !== MoveState::DONE || ! $move->company_id || ! static::installed()) {
            return null;
        }

        $settings = CompanySetting::forCompany((int) $move->company_id);

        if (! $settings->isPerpetual()) {
            return null;
        }

        $doneAt = $move->date ? Carbon::parse($move->date) : now();

        // I1-D7: only movements completed after the switch.
        if ($doneAt->lt($settings->perpetual_since)) {
            return null;
        }

        $product = Product::query()->withoutGlobalScopes()->find($move->product_id);

        if (! $product || ! $product->is_storable) {
            return null;
        }

        $source = Location::query()->withoutGlobalScopes()->find($move->source_location_id);
        $destination = Location::query()->withoutGlobalScopes()->find($move->destination_location_id);

        $fromStock = $this->isOwnStock($source, (int) $move->company_id);
        $toStock = $this->isOwnStock($destination, (int) $move->company_id);

        if ($fromStock === $toStock) {
            return null;
        }

        $quantity = $this->doneQuantity($move, $product);

        if ($quantity <= 0) {
            return null;
        }

        return DB::transaction(function () use ($move, $settings, $product, $source, $destination, $toStock, $quantity, $doneAt): ?ValuationLayer {
            // One valuation per movement, and one movement at a time per
            // product: the product row lock keeps two completions from both
            // reading the same average.
            Product::query()->withoutGlobalScopes()->whereKey($product->getKey())->lockForUpdate()->first();

            if (ValuationLayer::query()->withoutGlobalScopes()->where('move_id', $move->getKey())->exists()) {
                return null;
            }

            $companyId = (int) $move->company_id;
            $productId = (int) $product->getKey();

            [$onHandQuantity, $onHandValue] = $this->onHand($companyId, $productId);

            $average = $onHandQuantity > 0 ? $onHandValue / $onHandQuantity : (float) $product->cost;

            $method = $this->costMethod($productId);

            if ($method === ValuationLayer::FIFO) {
                $this->startFifo($companyId, $productId, $onHandQuantity, $onHandValue, $average);
            }

            $remainingQuantity = null;
            $remainingValue = null;

            if ($toStock) {
                $kind = match ($source?->type) {
                    LocationType::SUPPLIER => ValuationLayer::RECEIPT,
                    LocationType::CUSTOMER => ValuationLayer::RETURN_IN,
                    default                => ValuationLayer::ADJUSTMENT,
                };

                $unitCost = match (true) {
                    $kind === ValuationLayer::RECEIPT && (float) $move->price_unit > 0 => (float) $move->price_unit,
                    // FIFO: goods a customer returns come back at the cost
                    // they went out at, so the return undoes that sale's cost.
                    $method === ValuationLayer::FIFO && $kind === ValuationLayer::RETURN_IN => $this->returnedUnitCost($move) ?? $average,
                    // WF-3: a manufactured bag is worth the film and packing
                    // the order actually used, not the bag's own previous
                    // average. Using the average would leave "cost per bag"
                    // as whatever the product card said.
                    (bool) $move->order_id => $this->manufacturingOutputUnitCost($move, $quantity, $average),
                    default                => $average,
                };

                $value = round($quantity * $unitCost, 4);
                $signedQuantity = $quantity;

                if ($method === ValuationLayer::FIFO) {
                    $remainingQuantity = $quantity;
                    $remainingValue = $value;
                }
            } else {
                $kind = match (true) {
                    (bool) $move->is_scraped || $move->scrap_id      => ValuationLayer::SCRAP,
                    $destination?->type === LocationType::CUSTOMER   => ValuationLayer::DELIVERY,
                    $destination?->type === LocationType::SUPPLIER   => ValuationLayer::RETURN_OUT,
                    default                                          => ValuationLayer::ADJUSTMENT,
                };

                if ($method === ValuationLayer::FIFO) {
                    [$consumedValue, $shortfall, $lastUnitCost] = $this->consumeBatches($companyId, $productId, $quantity, $average);

                    // No batch left for part of it (user decision 2026-12-02):
                    // that part is booked at the last cost now and corrected
                    // when the next batch arrives (fillShortfalls()).
                    $shortfallValue = round($shortfall * $lastUnitCost, 4);
                    $value = -round($consumedValue + $shortfallValue, 4);
                    $unitCost = round(-$value / $quantity, 6);

                    if ($shortfall > 0) {
                        $remainingQuantity = -$shortfall;
                        $remainingValue = -$shortfallValue;
                    }
                } else {
                    $unitCost = $average;
                    $value = -round($quantity * $unitCost, 4);
                }

                $signedQuantity = -$quantity;
            }

            $layer = new ValuationLayer([
                'product_id'         => $productId,
                'move_id'            => $move->getKey(),
                'kind'               => $kind,
                'quantity'           => $signedQuantity,
                'unit_cost'          => $unitCost,
                'value'              => $value,
                'cost_method'        => $method,
                'remaining_quantity' => $remainingQuantity,
                'remaining_value'    => $remainingValue,
                'description'        => $move->reference ?: $move->name,
                'creator_id'         => auth()->id(),
            ]);
            // The move's company, never the acting user's.
            $layer->company_id = $move->company_id;
            $layer->save();

            if ($method === ValuationLayer::FIFO) {
                $this->post($layer, $settings, $doneAt);

                if ($toStock) {
                    $this->fillShortfalls($layer, $settings, $doneAt);
                }

                $this->refreshFifoCost($companyId, $productId);

                return $layer;
            }

            if ($toStock) {
                $newQuantity = $onHandQuantity + $quantity;

                if ($newQuantity > 0) {
                    Product::query()->withoutGlobalScopes()->whereKey($productId)
                        ->update(['cost' => round(($onHandValue + $value) / $newQuantity, 4)]);
                }
            }

            $this->post($layer, $settings, $doneAt);

            return $layer;
        });
    }

    /**
     * The costing method for a product (INV-D2, user 2026-12-02: per product
     * category): its category's, else the nearest parent's, else average
     * cost. A company's root category therefore decides for the whole
     * company. Read scope-free: a move is valued for its own company,
     * whoever completes it.
     */
    public function costMethod(int $productId): string
    {
        $categoryId = Product::query()->withoutGlobalScopes()->toBase()->where('id', $productId)->value('category_id');
        $seen = [];

        // The seen list stops a category loop from running for ever.
        while ($categoryId && ! isset($seen[$categoryId]) && count($seen) < 50) {
            $seen[$categoryId] = true;

            $category = Category::query()->withoutGlobalScopes()->toBase()
                ->where('id', $categoryId)
                ->first(['parent_id', 'cost_method']);

            if (! $category) {
                break;
            }

            if (in_array($category->cost_method, [ValuationLayer::AVERAGE, ValuationLayer::FIFO], true)) {
                return $category->cost_method;
            }

            $categoryId = $category->parent_id;
        }

        return ValuationLayer::AVERAGE;
    }

    /**
     * Before the first FIFO movement of a product (new to FIFO, or back from
     * average cost), the stock on hand becomes one batch at its average cost
     * (user decision 2026-12-02: the method may change while there is stock;
     * nothing in the past is revalued). Batches left from an earlier FIFO
     * period are closed: average cost has mixed them since.
     */
    protected function startFifo(int $companyId, int $productId, float $onHandQuantity, float $onHandValue, float $average): void
    {
        $lastMethod = ValuationLayer::query()->withoutGlobalScopes()->toBase()
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->orderByDesc('id')
            ->value('cost_method');

        if ($lastMethod === ValuationLayer::FIFO) {
            return;
        }

        ValuationLayer::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where('remaining_quantity', '!=', 0)
            ->update(['remaining_quantity' => 0, 'remaining_value' => 0]);

        if (round($onHandQuantity, 4) == 0.0) {
            return;
        }

        // No quantity or value of its own: both are already in the earlier
        // layers. A negative stock starts as goods still waiting for a batch.
        $start = new ValuationLayer([
            'product_id'         => $productId,
            'kind'               => ValuationLayer::FIFO_START,
            'quantity'           => 0,
            'unit_cost'          => round($average, 6),
            'value'              => 0,
            'cost_method'        => ValuationLayer::FIFO,
            'remaining_quantity' => round($onHandQuantity, 4),
            'remaining_value'    => round($onHandValue, 4),
            'description'        => __('inventories::stock-valuation.fifo-start'),
            'creator_id'         => auth()->id(),
        ]);
        $start->company_id = $companyId;
        $start->save();
    }

    /**
     * Take $quantity from the oldest batches first. Returns the value taken,
     * the quantity no batch could cover, and the cost per unit to book that
     * part at: the last batch used, else $fallbackUnitCost (the product's
     * last cost).
     *
     * @return array{0: float, 1: float, 2: float}
     */
    protected function consumeBatches(int $companyId, int $productId, float $quantity, float $fallbackUnitCost): array
    {
        $left = $quantity;
        $value = 0.0;
        $lastUnitCost = null;

        $batches = ValuationLayer::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where('remaining_quantity', '>', 0)
            ->orderBy('id')
            ->get();

        foreach ($batches as $batch) {
            if ($left <= 0.00005) {
                break;
            }

            $unitCost = $batch->remaining_value / $batch->remaining_quantity;
            $take = min($left, $batch->remaining_quantity);
            // A whole batch takes its exact remaining value, so rounding never
            // leaves a few cents behind in an empty batch.
            $taken = $take >= $batch->remaining_quantity ? $batch->remaining_value : round($take * $unitCost, 4);

            $batch->remaining_quantity = round($batch->remaining_quantity - $take, 4);
            $batch->remaining_value = round($batch->remaining_value - $taken, 4);
            $batch->save();

            $value += $taken;
            $left -= $take;
            $lastUnitCost = $unitCost;
        }

        return [round($value, 4), max(round($left, 4), 0.0), (float) ($lastUnitCost ?? $fallbackUnitCost)];
    }

    /**
     * A new FIFO batch first covers goods that went out with no batch left
     * (oldest first). They were booked at the last cost; the difference to
     * this batch's real cost moves from stock value to Cost of Goods Sold in
     * one correction layer and entry (user decision 2026-12-02), so the books
     * end as if the goods had been there.
     */
    protected function fillShortfalls(ValuationLayer $batch, CompanySetting $settings, CarbonInterface $date): void
    {
        $shortfalls = ValuationLayer::query()->withoutGlobalScopes()
            ->where('company_id', $batch->company_id)
            ->where('product_id', $batch->product_id)
            ->where('remaining_quantity', '<', 0)
            ->orderBy('id')
            ->get();

        $difference = 0.0;

        foreach ($shortfalls as $shortfall) {
            if ($batch->remaining_quantity <= 0.00005) {
                break;
            }

            $owed = -$shortfall->remaining_quantity;
            $take = min($owed, $batch->remaining_quantity);

            $real = $take >= $batch->remaining_quantity
                ? $batch->remaining_value
                : round($take * $batch->remaining_value / $batch->remaining_quantity, 4);
            $booked = $take >= $owed
                ? -$shortfall->remaining_value
                : round($take * $shortfall->remaining_value / $shortfall->remaining_quantity, 4);

            $batch->remaining_quantity = round($batch->remaining_quantity - $take, 4);
            $batch->remaining_value = round($batch->remaining_value - $real, 4);
            $batch->save();

            $shortfall->remaining_quantity = round($shortfall->remaining_quantity + $take, 4);
            $shortfall->remaining_value = round($shortfall->remaining_value + $booked, 4);
            $shortfall->save();

            $difference += $real - $booked;
        }

        $difference = round($difference, 4);

        if (abs($difference) < 0.005) {
            return;
        }

        $correction = new ValuationLayer([
            'product_id'          => $batch->product_id,
            'kind'                => ValuationLayer::COST_CORRECTION,
            'quantity'            => 0,
            'unit_cost'           => 0,
            'value'               => -$difference,
            'cost_of_goods_value' => $difference,
            'cost_method'         => ValuationLayer::FIFO,
            'batch_layer_id'      => $batch->getKey(),
            'description'         => __('inventories::stock-valuation.fifo-correction', ['reference' => (string) $batch->description]),
            'creator_id'          => auth()->id(),
        ]);
        $correction->company_id = $batch->company_id;
        $correction->save();

        if (Package::isPluginInstalled('accounts') && $settings->valuation_journal_id
            && $settings->stock_valuation_account_id && $settings->cost_of_goods_account_id) {
            $entry = app(StockValuationEntry::class)->postLines(
                companyId: (int) $batch->company_id,
                journalId: (int) $settings->valuation_journal_id,
                date: $date,
                amounts: [
                    [(int) $settings->stock_valuation_account_id, -round($difference, 2)],
                    [(int) $settings->cost_of_goods_account_id, round($difference, 2)],
                ],
                label: (string) $correction->description,
                reference: (string) $correction->description,
                creatorId: $correction->creator_id,
            );

            if ($entry) {
                $correction->account_move_id = $entry->getKey();
                $correction->save();
            }
        }
    }

    /**
     * FIFO: the product's cost price is what its open batches are worth per
     * unit, so reports that value stock at cost stay right (as I1-D5 does
     * for average cost). Unchanged while nothing is in stock.
     */
    protected function refreshFifoCost(int $companyId, int $productId): void
    {
        $open = ValuationLayer::query()->withoutGlobalScopes()->toBase()
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where('remaining_quantity', '>', 0)
            ->selectRaw('COALESCE(SUM(remaining_quantity), 0) as quantity, COALESCE(SUM(remaining_value), 0) as value')
            ->first();

        if ((float) $open->quantity > 0) {
            Product::query()->withoutGlobalScopes()->whereKey($productId)
                ->update(['cost' => round((float) $open->value / (float) $open->quantity, 4)]);
        }
    }

    /**
     * Unit cost of a manufacturing output move: materials already valued on
     * the order's consumed component moves, divided by the good quantity
     * coming into stock. Labour, power and overhead are not included
     * (plan 13 D-WF-3). By-products take their cost_share of that total;
     * the finished product takes the rest.
     *
     * Falls back to $fallback when manufacturing is not installed, the
     * consumed layers have no value yet, or the move is not an output of a
     * manufacturing order. Reads the order's company, scope-free.
     */
    protected function manufacturingOutputUnitCost(Move $move, float $quantity, float $fallback): float
    {
        if ($quantity <= 0 || ! $move->order_id) {
            return $fallback;
        }

        if (! Schema::hasColumn('inventories_moves', 'order_id') || ! Schema::hasTable('manufacturing_orders')) {
            return $fallback;
        }

        $orderId = (int) $move->order_id;
        $companyId = (int) $move->company_id;

        $consumedMoveIds = Move::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('raw_material_order_id', $orderId)
            ->where('state', MoveState::DONE)
            ->pluck('id');

        if ($consumedMoveIds->isEmpty()) {
            return $fallback;
        }

        $consumedValue = abs((float) ValuationLayer::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('move_id', $consumedMoveIds)
            ->sum('value'));

        if ($consumedValue <= 0) {
            return $fallback;
        }

        $byproductShare = min(100.0, max(0.0, (float) Move::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('order_id', $orderId)
            ->whereNotNull('byproduct_id')
            ->sum('cost_share'))) / 100.0;

        if ($move->byproduct_id) {
            $share = min(100.0, max(0.0, (float) $move->cost_share)) / 100.0;

            return round(($consumedValue * $share) / $quantity, 6);
        }

        $otherFinishedIds = Move::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('order_id', $orderId)
            ->whereNull('byproduct_id')
            ->whereKeyNot($move->getKey())
            ->pluck('id');

        $alreadyFinishedValue = $otherFinishedIds->isEmpty()
            ? 0.0
            : (float) ValuationLayer::query()->withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereIn('move_id', $otherFinishedIds)
                ->sum('value');

        $remaining = max(0.0, ($consumedValue * (1.0 - $byproductShare)) - $alreadyFinishedValue);

        return round($remaining / $quantity, 6);
    }

    /**
     * FIFO: the cost per unit a customer return goes back in at, the cost
     * its delivery went out at; null when the delivery is not known.
     */
    protected function returnedUnitCost(Move $move): ?float
    {
        if (! $move->origin_returned_move_id) {
            return null;
        }

        $unitCost = ValuationLayer::query()->withoutGlobalScopes()->toBase()
            ->where('company_id', $move->company_id)
            ->where('move_id', $move->origin_returned_move_id)
            ->value('unit_cost');

        return $unitCost !== null ? (float) $unitCost : null;
    }

    /**
     * Add a cost correction to FIFO batches in proportion to what is left of
     * each. Returns the share each batch took, by batch id; the last batch
     * takes the rounding remainder so the shares add up exactly.
     *
     * @param  Collection<int, ValuationLayer>  $batches
     * @return array<int, float>
     */
    protected function addToBatches(Collection $batches, float $amount): array
    {
        $open = (float) $batches->sum('remaining_quantity');
        $shares = [];

        if ($open <= 0 || $amount == 0.0) {
            return $shares;
        }

        $left = $amount;
        $lastId = $batches->last()->getKey();

        foreach ($batches as $batch) {
            $share = $batch->getKey() === $lastId ? round($left, 4) : round($amount * $batch->remaining_quantity / $open, 4);
            $left -= $share;

            $batch->remaining_value = round($batch->remaining_value + $share, 4);
            $batch->save();

            $shares[$batch->getKey()] = $share;
        }

        return $shares;
    }

    /**
     * FIFO: the open batches one purchase order line's receipts made.
     *
     * @return Collection<int, ValuationLayer>
     */
    protected function orderLineBatches(int $companyId, int $productId, int $orderLineId): Collection
    {
        return ValuationLayer::query()->withoutGlobalScopes()
            ->select('inventories_valuation_layers.*')
            ->join('inventories_moves', 'inventories_moves.id', '=', 'inventories_valuation_layers.move_id')
            ->where('inventories_valuation_layers.company_id', $companyId)
            ->where('inventories_valuation_layers.product_id', $productId)
            ->where('inventories_moves.purchase_order_line_id', $orderLineId)
            ->where('inventories_valuation_layers.kind', ValuationLayer::RECEIPT)
            ->where('inventories_valuation_layers.remaining_quantity', '>', 0)
            ->orderBy('inventories_valuation_layers.id')
            ->get();
    }

    /**
     * The quantity actually moved, in the product's own unit: the move's
     * done quantity is in the move's unit (a box of 12 is 12 units).
     */
    protected function doneQuantity(Move $move, Product $product): float
    {
        $quantity = (float) ($move->quantity ?: $move->product_uom_qty);

        $moveUom = $move->uom_id ? $move->uom()->withoutGlobalScopes()->first() : null;
        $productUom = $product->uom_id ? $product->uom()->withoutGlobalScopes()->first() : null;

        if ($moveUom && $productUom && $moveUom->getKey() !== $productUom->getKey()) {
            return (float) $moveUom->computeQuantity($quantity, $productUom);
        }

        return $quantity;
    }

    /**
     * Switch a company to perpetual valuation and record its opening stock:
     * every stocked product's quantity in the company's internal locations,
     * valued at its cost price (§6.3, after the company has reviewed costs),
     * with one entry Dr Stock Valuation, Cr the chosen opening account, dated
     * $openingDate (default: the switch). The opening account is equity for a
     * fresh start, or the expense account the purchase went to when the entry
     * corrects that purchase.
     *
     * Refused when the company is already perpetual, when Accounts is not
     * installed, or when an account is not the company's own.
     *
     * @return int The number of opening layers recorded.
     */
    public function switchToPerpetual(
        int $companyId,
        int $stockValuationAccountId,
        int $stockInputAccountId,
        int $costOfGoodsAccountId,
        int $openingAccountId,
        ?CarbonInterface $since = null,
        ?CarbonInterface $openingDate = null,
    ): int {
        if (! Package::isPluginInstalled('accounts')) {
            throw ValidationException::withMessages(['stock_valuation' => __('inventories::stock-valuation.errors.accounts-required')]);
        }

        $settings = CompanySetting::forCompany($companyId);

        if ($settings->isPerpetual()) {
            throw ValidationException::withMessages(['stock_valuation' => __('inventories::stock-valuation.errors.already-perpetual')]);
        }

        foreach ([$stockValuationAccountId, $stockInputAccountId, $costOfGoodsAccountId, $openingAccountId] as $accountId) {
            $owned = Account::query()->withoutGlobalScopes()->whereKey($accountId)
                ->where('deprecated', false)
                ->where(owned_by_company($companyId))
                ->exists();

            if (! $owned) {
                throw ValidationException::withMessages(['stock_valuation' => __('inventories::stock-valuation.errors.foreign-account')]);
            }
        }

        $since ??= now();
        // The opening entry may be dated apart from the switch (user,
        // 2026-12-02, TRACE365): stock bought and expensed earlier is matched
        // to that purchase on its own date, crediting the account it was
        // expensed to, so the month of the switch does not show a false gain.
        $openingDate ??= $since;

        return DB::transaction(function () use ($companyId, $settings, $stockValuationAccountId, $stockInputAccountId, $costOfGoodsAccountId, $openingAccountId, $since, $openingDate): int {
            $settings->forceFill([
                'stock_valuation'            => CompanySetting::PERPETUAL,
                'perpetual_since'            => $since,
                'stock_valuation_account_id' => $stockValuationAccountId,
                'stock_input_account_id'     => $stockInputAccountId,
                'cost_of_goods_account_id'   => $costOfGoodsAccountId,
                'valuation_journal_id'       => $this->valuationJournalId($companyId),
            ]);
            $settings->company_id = $companyId;
            $settings->save();

            $quantities = ProductQuantity::query()
                ->withoutGlobalScopes()
                ->join('inventories_locations', 'inventories_locations.id', '=', 'inventories_product_quantities.location_id')
                ->join('products_products', 'products_products.id', '=', 'inventories_product_quantities.product_id')
                ->where('inventories_product_quantities.company_id', $companyId)
                ->where('inventories_locations.type', LocationType::INTERNAL)
                ->where('products_products.is_storable', true)
                ->groupBy('inventories_product_quantities.product_id', 'products_products.cost', 'products_products.name')
                ->havingRaw('SUM(inventories_product_quantities.quantity) > 0')
                ->selectRaw('inventories_product_quantities.product_id as product_id, products_products.name as name, COALESCE(products_products.cost, 0) as cost, SUM(inventories_product_quantities.quantity) as quantity')
                ->get();

            $total = 0.0;

            foreach ($quantities as $row) {
                $value = round((float) $row->quantity * (float) $row->cost, 4);
                $total += $value;

                $layer = new ValuationLayer([
                    'product_id'  => $row->product_id,
                    'kind'        => ValuationLayer::OPENING,
                    'quantity'    => (float) $row->quantity,
                    'unit_cost'   => (float) $row->cost,
                    'value'       => $value,
                    'description' => __('inventories::stock-valuation.opening'),
                    'creator_id'  => auth()->id(),
                ]);
                $layer->company_id = $companyId;
                $layer->save();
            }

            $entry = app(StockValuationEntry::class)->post(
                companyId: $companyId,
                journalId: (int) $settings->valuation_journal_id,
                date: $openingDate,
                debitAccountId: $stockValuationAccountId,
                creditAccountId: $openingAccountId,
                amount: $total,
                label: __('inventories::stock-valuation.opening'),
                creatorId: auth()->id(),
            );

            if ($entry) {
                ValuationLayer::query()->withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('kind', ValuationLayer::OPENING)
                    ->whereNull('account_move_id')
                    ->update(['account_move_id' => $entry->getKey()]);
            }

            return $quantities->count();
        });
    }

    /**
     * Record a supplier bill's price difference for one purchase order line
     * (§6.5, user decision 2026-12-01): the bill paid $difference more (or,
     * negative, less) than the receipt valued $matchedQuantity units at.
     *
     * The part for units still in stock corrects stock value: the layer's
     * value, and a new average cost. The part for units already sold goes to
     * Cost of Goods Sold, recorded on the layer as `cost_of_goods_value`,
     * outside stock value. No separate price-difference account (user). Both
     * are posted in one entry against Stock Interim (Received), which then
     * holds exactly what the bill and the receipt still disagree on: nothing.
     *
     * Units still in stock are counted as min(on hand, matched): with average
     * cost the goods from one receipt cannot be told apart from the rest.
     */
    public function recordPriceDifference(
        int $companyId,
        int $productId,
        int $orderLineId,
        float $difference,
        float $matchedQuantity,
        CarbonInterface $date,
        string $label,
    ): ?ValuationLayer {
        $difference = round($difference, 2);

        if ($difference == 0.0 || $matchedQuantity <= 0 || ! static::installed()) {
            return null;
        }

        $settings = CompanySetting::forCompany($companyId);

        if (! $settings->isPerpetual()) {
            return null;
        }

        return DB::transaction(function () use ($companyId, $productId, $orderLineId, $difference, $matchedQuantity, $date, $label, $settings): ValuationLayer {
            // Same lock as a receipt or delivery: the average must not move
            // between reading the stock on hand and writing the new cost.
            Product::query()->withoutGlobalScopes()->whereKey($productId)->lockForUpdate()->first();

            [$onHandQuantity, $onHandValue] = $this->onHand($companyId, $productId);

            // FIFO: the goods of this order line can be told apart, so only
            // what is left of its own batches is still in stock.
            $fifo = $this->costMethod($productId) === ValuationLayer::FIFO;
            $batches = $fifo ? $this->orderLineBatches($companyId, $productId, $orderLineId) : collect();

            $inStock = $fifo
                ? min((float) $batches->sum('remaining_quantity'), $matchedQuantity)
                : min(max($onHandQuantity, 0.0), $matchedQuantity);
            $stockPart = round($difference * $inStock / $matchedQuantity, 2);
            $soldPart = round($difference - $stockPart, 2);

            $layer = new ValuationLayer([
                'product_id'             => $productId,
                'kind'                   => ValuationLayer::PRICE_DIFFERENCE,
                'quantity'               => 0,
                'unit_cost'              => 0,
                'value'                  => $stockPart,
                'cost_of_goods_value'    => $soldPart,
                'cost_method'            => $fifo ? ValuationLayer::FIFO : null,
                'purchase_order_line_id' => $orderLineId,
                'description'            => $label,
                'creator_id'             => auth()->id(),
            ]);
            $layer->company_id = $companyId;
            $layer->save();

            if ($fifo) {
                $this->addToBatches($batches, $stockPart);
                $this->refreshFifoCost($companyId, $productId);
            } elseif ($onHandQuantity > 0 && $stockPart != 0.0) {
                Product::query()->withoutGlobalScopes()->whereKey($productId)
                    ->update(['cost' => round(($onHandValue + $stockPart) / $onHandQuantity, 4)]);
            }

            if (Package::isPluginInstalled('accounts') && $settings->valuation_journal_id
                && $settings->stock_valuation_account_id && $settings->stock_input_account_id && $settings->cost_of_goods_account_id) {
                $entry = app(StockValuationEntry::class)->postLines(
                    companyId: $companyId,
                    journalId: (int) $settings->valuation_journal_id,
                    date: $date,
                    amounts: [
                        [(int) $settings->stock_valuation_account_id, $stockPart],
                        [(int) $settings->cost_of_goods_account_id, $soldPart],
                        [(int) $settings->stock_input_account_id, -$difference],
                    ],
                    label: $label,
                    reference: $label,
                    creatorId: $layer->creator_id,
                );

                if ($entry) {
                    $layer->account_move_id = $entry->getKey();
                    $layer->save();
                }
            }

            return $layer;
        });
    }

    /**
     * Add a landed cost (freight, duty, clearing) to the stock cost of the
     * goods of one shipment (I2, user 2026-12-02). `$products` maps each
     * product to [its share of the cost, the quantity received in that
     * shipment]; the share is split like a price difference: the part for
     * units still in stock corrects stock value and the average cost, the
     * part for units already sold goes to Cost of Goods Sold. One entry for
     * the whole cost: Dr Stock Valuation and Cost of Goods Sold, Cr the
     * account the charge was first booked to (so it is not counted twice as
     * an expense). Returns the entry's id, or null when nothing was posted.
     *
     * Under FIFO the third element lists the shipment's receipt layers (its
     * batches), and the stock part goes onto what is left of them.
     *
     * @param  array<int, array{0: float, 1: float, 2?: list<int>}>  $products
     */
    public function recordLandedCost(
        int $companyId,
        int $landedCostId,
        array $products,
        int $creditAccountId,
        CarbonInterface $date,
        string $label,
    ): ?int {
        $settings = CompanySetting::forCompany($companyId);

        if (! static::installed() || ! $settings->isPerpetual()) {
            return null;
        }

        return DB::transaction(function () use ($companyId, $landedCostId, $products, $creditAccountId, $date, $label, $settings): ?int {
            $layers = [];
            $stockTotal = 0.0;
            $soldTotal = 0.0;

            foreach ($products as $productId => $row) {
                [$amount, $receivedQuantity] = $row;
                $amount = round((float) $amount, 2);

                if ($amount == 0.0) {
                    continue;
                }

                // Same lock as receipts and deliveries: the average must not
                // move between reading stock on hand and writing the cost.
                Product::query()->withoutGlobalScopes()->whereKey($productId)->lockForUpdate()->first();

                if ($this->costMethod((int) $productId) === ValuationLayer::FIFO) {
                    [$stockPart, $soldPart, $productLayers] = $this->landFifo($companyId, (int) $productId, $landedCostId, $amount, (float) $receivedQuantity, $row[2] ?? [], $label);
                    array_push($layers, ...$productLayers);
                    $stockTotal += $stockPart;
                    $soldTotal += $soldPart;

                    continue;
                }

                [$onHandQuantity, $onHandValue] = $this->onHand($companyId, (int) $productId);

                $inStock = $receivedQuantity > 0 ? min(max($onHandQuantity, 0.0), (float) $receivedQuantity) : 0.0;
                $stockPart = $receivedQuantity > 0 ? round($amount * $inStock / (float) $receivedQuantity, 2) : 0.0;
                $soldPart = round($amount - $stockPart, 2);

                $layer = new ValuationLayer([
                    'product_id'          => $productId,
                    'kind'                => ValuationLayer::LANDED_COST,
                    'quantity'            => 0,
                    'unit_cost'           => 0,
                    'value'               => $stockPart,
                    'cost_of_goods_value' => $soldPart,
                    'landed_cost_id'      => $landedCostId,
                    'description'         => $label,
                    'creator_id'          => auth()->id(),
                ]);
                $layer->company_id = $companyId;
                $layer->save();
                $layers[] = $layer;

                if ($onHandQuantity > 0 && $stockPart != 0.0) {
                    Product::query()->withoutGlobalScopes()->whereKey($productId)
                        ->update(['cost' => round(($onHandValue + $stockPart) / $onHandQuantity, 4)]);
                }

                $stockTotal += $stockPart;
                $soldTotal += $soldPart;
            }

            return $this->postCostCorrection($layers, $settings, $companyId, $stockTotal, $soldTotal, $creditAccountId, $date, $label);
        });
    }

    /**
     * Take back a landed cost exactly as it was posted (its bill was reset or
     * cancelled): an opposite layer for each of its layers and one opposite
     * entry, so stock value, Cost of Goods Sold and the charge's account are
     * as before. Returns the entry's id, or null when there was nothing.
     */
    public function reverseLandedCost(int $companyId, int $landedCostId, int $creditAccountId, CarbonInterface $date, string $label): ?int
    {
        if (! static::installed()) {
            return null;
        }

        $settings = CompanySetting::forCompany($companyId);

        return DB::transaction(function () use ($companyId, $landedCostId, $creditAccountId, $date, $label, $settings): ?int {
            $posted = ValuationLayer::query()->withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('landed_cost_id', $landedCostId)
                ->where('kind', ValuationLayer::LANDED_COST)
                ->get();

            if ($posted->isEmpty()) {
                return null;
            }

            $layers = [];
            $stockTotal = 0.0;
            $soldTotal = 0.0;

            foreach ($posted->groupBy('product_id') as $productId => $productLayers) {
                $stockPart = -round((float) $productLayers->sum('value'), 2);
                $soldPart = -round((float) $productLayers->sum('cost_of_goods_value'), 2);

                if ($stockPart == 0.0 && $soldPart == 0.0) {
                    continue;
                }

                Product::query()->withoutGlobalScopes()->whereKey($productId)->lockForUpdate()->first();

                // Posted onto FIFO batches: take back only what those batches
                // still hold; what has been sold since comes out of Cost of
                // Goods Sold. Decided by how it was posted, not by today's
                // method, so a category change cannot strand a batch's value.
                if ($productLayers->whereNotNull('batch_layer_id')->isNotEmpty()) {
                    [$fifoStock, $fifoSold, $fifoLayers] = $this->reverseFifo($companyId, (int) $productId, $landedCostId, $productLayers, $label);
                    array_push($layers, ...$fifoLayers);
                    $stockTotal += $fifoStock;
                    $soldTotal += $fifoSold;

                    continue;
                }

                [$onHandQuantity, $onHandValue] = $this->onHand($companyId, (int) $productId);

                $layer = new ValuationLayer([
                    'product_id'          => $productId,
                    'kind'                => ValuationLayer::LANDED_COST,
                    'quantity'            => 0,
                    'unit_cost'           => 0,
                    'value'               => $stockPart,
                    'cost_of_goods_value' => $soldPart,
                    'landed_cost_id'      => $landedCostId,
                    'description'         => $label,
                    'creator_id'          => auth()->id(),
                ]);
                $layer->company_id = $companyId;
                $layer->save();
                $layers[] = $layer;

                if ($onHandQuantity > 0 && $stockPart != 0.0) {
                    Product::query()->withoutGlobalScopes()->whereKey($productId)
                        ->update(['cost' => round(($onHandValue + $stockPart) / $onHandQuantity, 4)]);
                }

                $stockTotal += $stockPart;
                $soldTotal += $soldPart;
            }

            return $this->postCostCorrection($layers, $settings, $companyId, $stockTotal, $soldTotal, $creditAccountId, $date, $label);
        });
    }

    /**
     * FIFO landed cost for one product: the part for units still in the
     * shipment's batches goes onto those batches (one layer per batch, its
     * unit cost the uplift per unit, so a reversal knows how much each unit
     * carries); the rest is Cost of Goods Sold.
     *
     * @param  list<int>  $batchIds
     * @return array{0: float, 1: float, 2: list<ValuationLayer>}
     */
    protected function landFifo(int $companyId, int $productId, int $landedCostId, float $amount, float $receivedQuantity, array $batchIds, string $label): array
    {
        $batches = ValuationLayer::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->whereIn('id', $batchIds ?: [0])
            ->where('remaining_quantity', '>', 0)
            ->orderBy('id')
            ->get();

        $open = (float) $batches->sum('remaining_quantity');
        $inStock = $receivedQuantity > 0 ? min($open, $receivedQuantity) : 0.0;
        $stockPart = $receivedQuantity > 0 ? round($amount * $inStock / $receivedQuantity, 2) : 0.0;
        $soldPart = round($amount - $stockPart, 2);

        $remaining = $batches->pluck('remaining_quantity', 'id');
        $layers = [];

        foreach ($this->addToBatches($batches, $stockPart) as $batchId => $share) {
            $layers[] = $this->landedCostLayer($companyId, $productId, $landedCostId, $share, 0.0, $batchId, $share / (float) $remaining[$batchId], $label);
        }

        if ($soldPart != 0.0) {
            $layers[] = $this->landedCostLayer($companyId, $productId, $landedCostId, 0.0, $soldPart, null, 0.0, $label);
        }

        $this->refreshFifoCost($companyId, $productId);

        return [$stockPart, $soldPart, $layers];
    }

    /**
     * Take back a FIFO landed cost: each batch gives back its uplift for the
     * units it still holds; the rest of what was posted comes out of Cost of
     * Goods Sold, so the total taken back equals the total posted.
     *
     * @param  Collection<int, ValuationLayer>  $posted
     * @return array{0: float, 1: float, 2: list<ValuationLayer>}
     */
    protected function reverseFifo(int $companyId, int $productId, int $landedCostId, Collection $posted, string $label): array
    {
        $stockTotal = 0.0;
        $soldTotal = 0.0;
        $layers = [];

        foreach ($posted->whereNotNull('batch_layer_id')->groupBy('batch_layer_id') as $batchId => $batchLayers) {
            $net = round((float) $batchLayers->sum('value'), 4);

            if ($net == 0.0) {
                continue;
            }

            $uplift = (float) $batchLayers->firstWhere('unit_cost', '!=', 0)?->unit_cost;
            $batch = ValuationLayer::query()->withoutGlobalScopes()->where('company_id', $companyId)->find($batchId);
            $held = $batch && $batch->remaining_quantity > 0 ? round($uplift * $batch->remaining_quantity, 2) : 0.0;
            $stockBack = $net > 0 ? -min($net, max($held, 0.0)) : -max($net, min($held, 0.0));
            $soldBack = round(-$net - $stockBack, 2);

            if ($batch && $stockBack != 0.0) {
                $batch->remaining_value = round($batch->remaining_value + $stockBack, 4);
                $batch->save();
            }

            $layers[] = $this->landedCostLayer($companyId, $productId, $landedCostId, $stockBack, $soldBack, (int) $batchId, 0.0, $label);
            $stockTotal += $stockBack;
            $soldTotal += $soldBack;
        }

        $sold = round((float) $posted->whereNull('batch_layer_id')->sum('cost_of_goods_value'), 4);

        if ($sold != 0.0) {
            $layers[] = $this->landedCostLayer($companyId, $productId, $landedCostId, 0.0, -$sold, null, 0.0, $label);
            $soldTotal -= $sold;
        }

        $this->refreshFifoCost($companyId, $productId);

        return [$stockTotal, $soldTotal, $layers];
    }

    protected function landedCostLayer(int $companyId, int $productId, int $landedCostId, float $value, float $costOfGoods, ?int $batchId, float $unitCost, string $label): ValuationLayer
    {
        $layer = new ValuationLayer([
            'product_id'          => $productId,
            'kind'                => ValuationLayer::LANDED_COST,
            'quantity'            => 0,
            'unit_cost'           => round($unitCost, 6),
            'value'               => round($value, 4),
            'cost_of_goods_value' => round($costOfGoods, 4),
            'cost_method'         => ValuationLayer::FIFO,
            'batch_layer_id'      => $batchId,
            'landed_cost_id'      => $landedCostId,
            'description'         => $label,
            'creator_id'          => auth()->id(),
        ]);
        $layer->company_id = $companyId;
        $layer->save();

        return $layer;
    }

    /**
     * One entry for a cost correction that has no quantity (landed cost):
     * Dr Stock Valuation (stock part), Dr Cost of Goods Sold (sold part),
     * Cr the given account (the total); negative amounts swap the sides.
     *
     * @param  list<ValuationLayer>  $layers
     */
    protected function postCostCorrection(array $layers, CompanySetting $settings, int $companyId, float $stockTotal, float $soldTotal, int $creditAccountId, CarbonInterface $date, string $label): ?int
    {
        if ($layers === [] || ! Package::isPluginInstalled('accounts') || ! $settings->valuation_journal_id
            || ! $settings->stock_valuation_account_id || ! $settings->cost_of_goods_account_id) {
            return null;
        }

        $stockTotal = round($stockTotal, 2);
        $soldTotal = round($soldTotal, 2);

        $entry = app(StockValuationEntry::class)->postLines(
            companyId: $companyId,
            journalId: (int) $settings->valuation_journal_id,
            date: $date,
            amounts: [
                [(int) $settings->stock_valuation_account_id, $stockTotal],
                [(int) $settings->cost_of_goods_account_id, $soldTotal],
                [$creditAccountId, -round($stockTotal + $soldTotal, 2)],
            ],
            label: $label,
            reference: $label,
            creatorId: auth()->id(),
        );

        if (! $entry) {
            return null;
        }

        foreach ($layers as $layer) {
            $layer->account_move_id = $entry->getKey();
            $layer->save();
        }

        return (int) $entry->getKey();
    }

    /**
     * The price difference already recorded for one purchase order line, in
     * stock and in cost of goods together, so a recompute posts only what is
     * still missing.
     */
    public function recordedPriceDifference(int $companyId, int $orderLineId): float
    {
        if (! static::installed()) {
            return 0.0;
        }

        return (float) ValuationLayer::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('purchase_order_line_id', $orderLineId)
            ->where('kind', ValuationLayer::PRICE_DIFFERENCE)
            ->selectRaw('COALESCE(SUM(value + cost_of_goods_value), 0) as total')
            ->value('total');
    }

    /**
     * The company's stock of one product by its layers: [quantity, value].
     *
     * @return array{0: float, 1: float}
     */
    public function onHand(int $companyId, int $productId): array
    {
        $row = ValuationLayer::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->selectRaw('COALESCE(SUM(quantity), 0) as quantity, COALESCE(SUM(value), 0) as value')
            ->first();

        return [(float) $row->quantity, (float) $row->value];
    }

    /**
     * Whether the company records stock value as goods move. The one rule
     * other modules read (Sales: a goods invoice must make its delivery).
     */
    public static function isPerpetual(?int $companyId): bool
    {
        return $companyId !== null && static::installed() && CompanySetting::forCompany($companyId)->isPerpetual();
    }

    /**
     * The Stock Interim (Received) account a bill line for this product uses,
     * or null to keep the normal expense account: only a stocked product in
     * a perpetual company. Read scope-free for the given company.
     */
    public function stockInputAccountFor(int $productId, ?int $companyId): ?int
    {
        if (! $companyId || ! static::installed()) {
            return null;
        }

        $settings = CompanySetting::forCompany($companyId);

        if (! $settings->isPerpetual() || ! $settings->stock_input_account_id) {
            return null;
        }

        $storable = Product::query()->withoutGlobalScopes()->whereKey($productId)->value('is_storable');

        return $storable ? $settings->stock_input_account_id : null;
    }

    /**
     * Whether the valuation tables exist yet. Every completed move asks, and
     * during a deploy, or in an installation whose Inventory migrations have
     * not run, the code arrives before the tables: valuation must then do
     * nothing rather than stop the stock movement. Remembered only once true.
     */
    protected static bool $installed = false;

    protected static function installed(): bool
    {
        return static::$installed = static::$installed || Schema::hasTable('inventories_company_settings');
    }

    protected function isOwnStock(?Location $location, int $companyId): bool
    {
        return $location !== null
            && $location->type === LocationType::INTERNAL
            && ($location->company_id === null || (int) $location->company_id === $companyId);
    }

    protected function post(ValuationLayer $layer, CompanySetting $settings, CarbonInterface $date): void
    {
        if (! Package::isPluginInstalled('accounts') || ! $settings->valuation_journal_id) {
            return;
        }

        $stock = $settings->stock_valuation_account_id;
        $input = $settings->stock_input_account_id;
        $cost = $settings->cost_of_goods_account_id;

        if (! $stock || ! $input || ! $cost) {
            return;
        }

        // Debit and credit for an incoming layer; StockValuationEntry swaps
        // them for the negative value of an outgoing one.
        [$debit, $credit] = match ($layer->kind) {
            ValuationLayer::RECEIPT, ValuationLayer::RETURN_OUT => [$stock, $input],
            default                                             => [$stock, $cost],
        };

        $entry = app(StockValuationEntry::class)->post(
            companyId: (int) $layer->company_id,
            journalId: (int) $settings->valuation_journal_id,
            date: $date,
            debitAccountId: $debit,
            creditAccountId: $credit,
            amount: (float) $layer->value,
            label: (string) $layer->description,
            reference: (string) $layer->description,
            creatorId: $layer->creator_id,
        );

        if ($entry) {
            $layer->account_move_id = $entry->getKey();
            $layer->save();
        }
    }

    /**
     * The company's "Inventory Valuation" journal (code STJ), created the
     * first time a company switches (I1-D4).
     */
    protected function valuationJournalId(int $companyId): int
    {
        $existing = Journal::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('code', 'STJ')
            ->value('id');

        if ($existing) {
            return (int) $existing;
        }

        $journal = new Journal([
            'name'                    => __('inventories::stock-valuation.journal'),
            'code'                    => 'STJ',
            'type'                    => JournalType::GENERAL,
            'show_on_dashboard'       => false,
            'auto_check_on_post'      => true,
            'invoice_reference_type'  => 'invoice',
            'invoice_reference_model' => 'aureus',
        ]);
        $journal->company_id = $companyId;
        $journal->save();

        return (int) $journal->getKey();
    }
}
