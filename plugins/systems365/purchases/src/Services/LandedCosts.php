<?php

namespace Systems365\Purchase\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Expense as AccountExpense;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\Inventory\Services\StockValuation;
use Systems365\Invoice\Models\Bill;
use Systems365\Invoice\Models\Expense as InvoiceExpense;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Product\Models\Product;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Models\LandedCost;
use Systems365\Purchase\Models\LandedCostAllocation;
use Systems365\Purchase\Models\Order;

/**
 * Landed costs (I2, docs/completed/inventory-plan.md; user 2026-12-02):
 * freight, duty and clearing are added to the stock cost of the goods of the
 * shipment they belong to. A shipment is a purchase order: every order
 * carries its own landed costs.
 *
 * A charge comes from a posted supplier bill (its charge lines) or from an
 * expense (duty or port charges paid by bank or mobile money, no bill). Each
 * charge is shared between the received products of the chosen orders by
 * value (the default), quantity, weight or equally; the method a charge
 * product used last is offered again. Each product's share is split, like a
 * price difference, between units still in stock (stock value, average
 * cost) and units already sold (Cost of Goods Sold), and the shares are kept
 * per order and product (allocations) for the order's cost breakdown.
 *
 * The charge was booked to an expense account; adding it to stock cost
 * credits that account, so it is counted once. Resetting or cancelling the
 * bill, or editing or deleting the expense (which resets its entry), takes
 * the landed costs back (reverseFor()).
 *
 * Every guard is repeated here, not only on the screen: the super-admin
 * Gate::before skips policies. Reads are scope-free and filtered by the
 * document's company.
 */
class LandedCosts
{
    public const LANG = 'purchases::filament/contributions/bill.landed-cost';

    // ---- Bills ------------------------------------------------------------

    /**
     * Whether "Add to stock cost" applies to this bill: posted, in a company
     * that values stock as it moves and has Purchases, with a charge line
     * not yet added.
     */
    public function offered(Move $bill): bool
    {
        return $this->billApplies($bill) && $this->chargeLines($bill)->isNotEmpty();
    }

    /** Whether the signed-in user may add landed costs from this bill. */
    public function mayApply(Move $bill): bool
    {
        $user = Auth::user();
        $policyBill = Bill::withoutGlobalScopes()->find($bill->getKey());

        return $user !== null && $policyBill !== null && $user->can('update', $policyBill);
    }

    /**
     * Bill lines that can become landed costs: charges, not goods (no product,
     * or a product that is not stocked), positive, not already added.
     *
     * @return Collection<int, MoveLine>
     */
    public function chargeLines(Move $bill): Collection
    {
        $lines = MoveLine::withoutGlobalScopes()
            ->where('move_id', $bill->getKey())
            ->where('company_id', $bill->company_id)
            ->where('display_type', DisplayType::PRODUCT)
            ->where('balance', '>', 0)
            ->whereNotIn('id', $this->activeLineIds())
            ->orderBy('id')
            ->get();

        $stocked = Product::withoutGlobalScopes()
            ->whereKey($lines->pluck('product_id')->filter())
            ->where('is_storable', true)
            ->pluck('id')
            ->all();

        return $lines->reject(fn (MoveLine $line): bool => $line->product_id && in_array($line->product_id, $stocked, true))->values();
    }

    /**
     * Add the chosen bill lines to the stock cost of the chosen shipments,
     * each shared the way given for it ($splits[lineId], value if absent).
     *
     * @param  list<int>  $lineIds
     * @param  list<int>  $orderIds
     * @param  array<int, string>  $splits
     * @return Collection<int, LandedCost>
     */
    public function apply(Move $bill, array $lineIds, array $orderIds, array $splits = []): Collection
    {
        if (! $this->billApplies($bill)) {
            throw ValidationException::withMessages(['landed_cost' => __(self::LANG.'.errors.not-available')]);
        }

        if (! $this->mayApply($bill)) {
            throw ValidationException::withMessages(['landed_cost' => __(self::LANG.'.errors.not-allowed')]);
        }

        return DB::transaction(function () use ($bill, $lineIds, $orderIds, $splits): Collection {
            // One landed cost at a time per bill: a double click must not add
            // the same line twice.
            Move::withoutGlobalScopes()->whereKey($bill->getKey())->lockForUpdate()->first();

            $lines = $this->chargeLines($bill)->whereIn('id', array_map('intval', $lineIds))->values();

            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['lines' => __(self::LANG.'.errors.no-lines')]);
            }

            $orders = $this->chosenOrders((int) $bill->company_id, $orderIds);
            $label = __(self::LANG.'.entry', ['bill' => $bill->name, 'orders' => $orders->pluck('name')->implode(', ')]);

            return $lines->map(fn (MoveLine $line): LandedCost => $this->record(
                companyId: (int) $bill->company_id,
                sourceMoveId: (int) $bill->getKey(),
                line: $line,
                expenseId: null,
                orders: $orders,
                split: $this->validSplit($splits[$line->getKey()] ?? null),
                date: $bill->date,
                label: $label,
            ));
        });
    }

    // ---- Expenses ----------------------------------------------------------

    /**
     * Whether "Add to stock cost" applies to this expense (duty or port
     * charges paid without a bill): posted, in a perpetual company with
     * Purchases, its expense line not yet added.
     */
    public function offeredForExpense(AccountExpense $expense): bool
    {
        return $this->expenseApplies($expense) && $this->expenseLine($expense) !== null;
    }

    public function mayApplyExpense(AccountExpense $expense): bool
    {
        $user = Auth::user();
        $policyExpense = InvoiceExpense::withoutGlobalScopes()->find($expense->getKey());

        return $user !== null && $policyExpense !== null && $user->can('update', $policyExpense);
    }

    /**
     * Add an expense to the stock cost of the chosen shipments.
     *
     * @param  list<int>  $orderIds
     */
    public function applyExpense(AccountExpense $expense, array $orderIds, ?string $split = null): LandedCost
    {
        if (! $this->expenseApplies($expense)) {
            throw ValidationException::withMessages(['landed_cost' => __(self::LANG.'.errors.not-available-expense')]);
        }

        if (! $this->mayApplyExpense($expense)) {
            throw ValidationException::withMessages(['landed_cost' => __(self::LANG.'.errors.not-allowed-expense')]);
        }

        return DB::transaction(function () use ($expense, $orderIds, $split): LandedCost {
            Move::withoutGlobalScopes()->whereKey($expense->move_id)->lockForUpdate()->first();

            $line = $this->expenseLine($expense);

            if (! $line) {
                throw ValidationException::withMessages(['landed_cost' => __(self::LANG.'.errors.no-lines')]);
            }

            $orders = $this->chosenOrders((int) $expense->company_id, $orderIds);
            // Read past the scopes: the entry's owner may not be who acts.
            $entry = Move::withoutGlobalScopes()->find($expense->move_id);

            return $this->record(
                companyId: (int) $expense->company_id,
                sourceMoveId: (int) $expense->move_id,
                line: $line,
                expenseId: (int) $expense->getKey(),
                orders: $orders,
                split: $this->validSplit($split),
                date: $entry?->date ?? $expense->date,
                label: __(self::LANG.'.entry', ['bill' => $expense->number ?: $entry?->name, 'orders' => $orders->pluck('name')->implode(', ')]),
            );
        });
    }

    /**
     * The expense's own line in its entry: the debit on its expense account
     * (the net amount, without tax), if posted and not already added.
     */
    public function expenseLine(AccountExpense $expense): ?MoveLine
    {
        if (! $expense->move_id) {
            return null;
        }

        return MoveLine::withoutGlobalScopes()
            ->where('move_id', $expense->move_id)
            ->where('company_id', $expense->company_id)
            ->where('account_id', $expense->expense_account_id)
            ->where('parent_state', MoveState::POSTED->value)
            ->where('balance', '>', 0)
            ->whereNotIn('id', $this->activeLineIds())
            ->orderBy('id')
            ->first();
    }

    // ---- Shared -------------------------------------------------------------

    /**
     * Shipments a cost can go to: the company's confirmed purchase orders
     * with goods received, most recent first; $first are listed first.
     *
     * @param  list<int>  $first
     * @return array<int, string>
     */
    public function shipmentOptions(int $companyId, array $first = []): array
    {
        return $this->receivedOrders($companyId)
            ->sortBy(fn (Order $order): int => in_array($order->getKey(), $first, true) ? 0 : 1, SORT_REGULAR)
            ->mapWithKeys(fn (Order $order): array => [
                $order->getKey() => trim($order->name.' · '.($order->partner?->name ?? '').' · '.optional($order->ordered_at)->format('Y-m-d'), ' ·'),
            ])
            ->all();
    }

    /** @return list<int> The bill's own orders that have goods received: preselected. */
    public function defaultShipments(Move $bill): array
    {
        $received = $this->receivedOrders((int) $bill->company_id)->modelKeys();

        return array_values(array_intersect($this->ownOrderIds($bill), $received));
    }

    /** @return list<int> */
    public function ownOrderIds(Move $bill): array
    {
        $attached = DB::table('purchases_order_account_moves')->where('move_id', $bill->getKey())->pluck('order_id');
        $fromLines = DB::table('purchases_order_lines')
            ->whereIn('id', MoveLine::withoutGlobalScopes()->where('move_id', $bill->getKey())->whereNotNull('purchase_order_line_id')->select('purchase_order_line_id'))
            ->pluck('order_id');

        return $attached->merge($fromLines)->map(fn ($id): int => (int) $id)->unique()->values()->all();
    }

    /**
     * The split a charge line starts on: the method last used in this
     * company for the same charge product (freight keeps "by weight", duty
     * "by value"), else by value.
     */
    public function defaultSplit(MoveLine $line): string
    {
        if (! $line->product_id) {
            return LandedCost::SPLIT_BY_VALUE;
        }

        $last = LandedCost::withoutGlobalScopes()
            ->where('company_id', $line->company_id)
            ->whereIn('bill_line_id', MoveLine::withoutGlobalScopes()->where('product_id', $line->product_id)->select('id'))
            ->orderByDesc('id')
            ->value('split_method');

        return $this->validSplit($last);
    }

    /** @return array<string, string> */
    public static function splitOptions(): array
    {
        return collect(LandedCost::SPLIT_METHODS)
            ->mapWithKeys(fn (string $method): array => [$method => __(self::LANG.'.split.'.$method)])
            ->all();
    }

    /**
     * The document was reset to draft or cancelled (a bill, or an expense's
     * entry, which an edit or delete resets): its charges are no longer
     * booked, so every landed cost made from it is taken back, dated today
     * (the document's own month may be locked by then).
     */
    public function reverseFor(Move $move): void
    {
        if (! Package::isPluginInstalled('inventories')) {
            return;
        }

        $active = LandedCost::withoutGlobalScopes()
            ->where('company_id', $move->company_id)
            ->where('bill_id', $move->getKey())
            ->whereNull('reversed_at')
            ->get();

        foreach ($active as $landedCost) {
            DB::transaction(function () use ($landedCost, $move): void {
                app(StockValuation::class)->reverseLandedCost(
                    companyId: (int) $landedCost->company_id,
                    landedCostId: (int) $landedCost->getKey(),
                    creditAccountId: (int) $landedCost->account_id,
                    date: now(),
                    label: __(self::LANG.'.reversed', ['bill' => $move->name]),
                );

                $landedCost->forceFill(['reversed_at' => now()])->save();
            });
        }
    }

    /**
     * Landed costs still in force made from a document (a bill, or an
     * expense's entry), with their shipments.
     *
     * @return Collection<int, LandedCost>
     */
    public function activeFor(int $companyId, int $sourceMoveId): Collection
    {
        return LandedCost::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('bill_id', $sourceMoveId)
            ->whereNull('reversed_at')
            ->with(['orders' => fn ($query) => $query->withoutGlobalScopes()])
            ->orderBy('id')
            ->get();
    }

    /**
     * The shipment's landed cost for the order view: each landed cost still
     * in force with its share of this order, and per product the quantity
     * received, the goods cost, the landed cost and both per unit.
     *
     * @return array{charges: list<array{source: string, split: string, amount: float}>, products: list<array{product: string, quantity: float, goods: float, landed: float, goods_unit: ?float, landed_unit: ?float, total_unit: ?float}>, goods: float, landed: float}
     */
    public function shipmentSummary(Order $order): array
    {
        $allocations = LandedCostAllocation::query()
            ->where('order_id', $order->getKey())
            ->whereIn('landed_cost_id', LandedCost::withoutGlobalScopes()
                ->where('company_id', $order->company_id)
                ->whereNull('reversed_at')
                ->select('id'))
            ->with(['landedCost' => fn ($query) => $query->withoutGlobalScopes()->with(['billLine' => fn ($line) => $line->withoutGlobalScopes(), 'bill' => fn ($move) => $move->withoutGlobalScopes()])])
            ->get();

        $charges = $allocations->groupBy('landed_cost_id')->map(function (Collection $rows): array {
            $landedCost = $rows->first()->landedCost;

            return [
                'source' => trim(($landedCost->bill?->name ?? '').' · '.($landedCost->billLine?->name ?? ''), ' ·'),
                'split'  => self::splitOptions()[$landedCost->split_method] ?? $landedCost->split_method,
                'amount' => round((float) $rows->sum('amount'), 2),
            ];
        })->values()->all();

        $goods = $this->receivedRows((int) $order->company_id, [(int) $order->getKey()]);
        $landedByProduct = $allocations->groupBy('product_id')->map(fn (Collection $rows): float => (float) $rows->sum('amount'));
        $names = Product::withoutGlobalScopes()->whereKey($goods->pluck('product_id'))->pluck('name', 'id');

        $products = $goods->map(function (array $row) use ($landedByProduct, $names): array {
            $quantity = $row['quantity'];
            $landed = round((float) ($landedByProduct[$row['product_id']] ?? 0), 2);

            return [
                'product'     => (string) ($names[$row['product_id']] ?? $row['product_id']),
                'quantity'    => $quantity,
                'goods'       => round($row['value'], 2),
                'landed'      => $landed,
                'goods_unit'  => $quantity > 0 ? round($row['value'] / $quantity, 4) : null,
                'landed_unit' => $quantity > 0 ? round($landed / $quantity, 4) : null,
                'total_unit'  => $quantity > 0 ? round(($row['value'] + $landed) / $quantity, 4) : null,
            ];
        })->values()->all();

        return [
            'charges'  => $charges,
            'products' => $products,
            'goods'    => round((float) $goods->sum('value'), 2),
            'landed'   => round((float) $allocations->sum('amount'), 2),
        ];
    }

    // ---- Internals ----------------------------------------------------------

    /**
     * Record one charge line as a landed cost on the chosen orders: shares
     * per order and product by the split method, the allocations, then the
     * stock valuation layers and entry per product.
     */
    protected function record(int $companyId, int $sourceMoveId, MoveLine $line, ?int $expenseId, Collection $orders, string $split, $date, string $label): LandedCost
    {
        $rows = $this->receivedRows($companyId, $orders->modelKeys());
        $bases = $this->bases($rows, $split);
        $total = array_sum($bases);

        if ($total <= 0) {
            throw ValidationException::withMessages(['orders' => __(
                $split === LandedCost::SPLIT_BY_WEIGHT ? self::LANG.'.errors.no-weight' : self::LANG.'.errors.no-goods'
            )]);
        }

        $amount = round((float) $line->balance, 2);

        $landedCost = new LandedCost([
            'bill_id'      => $sourceMoveId,
            'bill_line_id' => $line->getKey(),
            'expense_id'   => $expenseId,
            'account_id'   => $line->account_id,
            'amount'       => $amount,
            'split_method' => $split,
            'creator_id'   => Auth::id(),
        ]);
        // The document's company, never the acting user's.
        $landedCost->company_id = $companyId;
        $landedCost->save();
        $landedCost->orders()->sync($orders->modelKeys());

        // Shares per order and product; the last row takes the rounding
        // remainder so the shares add up to the amount exactly.
        $left = $amount;
        $keys = array_keys($bases);
        $lastKey = end($keys);
        $perProduct = [];

        foreach ($rows as $key => $row) {
            $share = $key === $lastKey ? round($left, 2) : round($amount * $bases[$key] / $total, 2);
            $left -= $share;

            LandedCostAllocation::query()->create([
                'landed_cost_id' => $landedCost->getKey(),
                'order_id'       => $row['order_id'],
                'product_id'     => $row['product_id'],
                'quantity'       => $row['quantity'],
                'amount'         => $share,
            ]);

            $perProduct[$row['product_id']][0] = ($perProduct[$row['product_id']][0] ?? 0) + $share;
            $perProduct[$row['product_id']][1] = ($perProduct[$row['product_id']][1] ?? 0) + $row['quantity'];
        }

        // FIFO products take the cost onto this shipment's own batches.
        foreach ($this->receiptLayerIds($companyId, $orders->modelKeys()) as $productId => $layerIds) {
            if (isset($perProduct[$productId])) {
                $perProduct[$productId][2] = $layerIds;
            }
        }

        $moveId = app(StockValuation::class)->recordLandedCost(
            companyId: $companyId,
            landedCostId: (int) $landedCost->getKey(),
            products: $perProduct,
            creditAccountId: (int) $line->account_id,
            date: $date ?? now(),
            label: $label,
        );

        $landedCost->forceFill(['account_move_id' => $moveId])->save();

        return $landedCost;
    }

    /**
     * Each row's weight in the split: received value, quantity, quantity ×
     * the product's weight, or 1 (equally).
     *
     * @param  Collection<string, array{order_id: int, product_id: int, value: float, quantity: float}>  $rows
     * @return array<string, float>
     */
    protected function bases(Collection $rows, string $split): array
    {
        $weights = $split === LandedCost::SPLIT_BY_WEIGHT
            ? Product::withoutGlobalScopes()->whereKey($rows->pluck('product_id')->unique())->pluck('weight', 'id')
            : collect();

        return $rows->map(fn (array $row): float => match ($split) {
            LandedCost::SPLIT_BY_QUANTITY => max($row['quantity'], 0.0),
            LandedCost::SPLIT_BY_WEIGHT   => max($row['quantity'] * (float) ($weights[$row['product_id']] ?? 0), 0.0),
            LandedCost::SPLIT_EQUALLY     => 1.0,
            default                       => max($row['value'], 0.0),
        })->all();
    }

    /**
     * What the orders' receipts booked, per order and product (value and
     * quantity, net of returns to the vendor), from the company's valuation
     * layers: the basis the cost is shared on. Rows with no value left are
     * dropped.
     *
     * @param  list<int>  $orderIds
     * @return Collection<string, array{order_id: int, product_id: int, value: float, quantity: float}>
     */
    protected function receivedRows(int $companyId, array $orderIds): Collection
    {
        return ValuationLayer::query()->withoutGlobalScopes()
            ->join('inventories_moves', 'inventories_moves.id', '=', 'inventories_valuation_layers.move_id')
            ->join('purchases_order_lines', 'purchases_order_lines.id', '=', 'inventories_moves.purchase_order_line_id')
            ->where('inventories_valuation_layers.company_id', $companyId)
            ->whereIn('purchases_order_lines.order_id', $orderIds)
            ->whereIn('inventories_valuation_layers.kind', [ValuationLayer::RECEIPT, ValuationLayer::RETURN_OUT])
            ->groupBy('purchases_order_lines.order_id', 'inventories_valuation_layers.product_id')
            ->orderBy('purchases_order_lines.order_id')
            ->orderBy('inventories_valuation_layers.product_id')
            ->selectRaw('purchases_order_lines.order_id as order_id, inventories_valuation_layers.product_id as product_id, SUM(inventories_valuation_layers.value) as value, SUM(inventories_valuation_layers.quantity) as quantity')
            ->get()
            ->filter(fn ($row): bool => (float) $row->value > 0 && (float) $row->quantity > 0)
            ->mapWithKeys(fn ($row): array => [
                $row->order_id.'-'.$row->product_id => [
                    'order_id'   => (int) $row->order_id,
                    'product_id' => (int) $row->product_id,
                    'value'      => (float) $row->value,
                    'quantity'   => (float) $row->quantity,
                ],
            ]);
    }

    /**
     * The receipt layers of the orders' goods, per product: under FIFO each
     * one is a batch that can carry its share of the cost.
     *
     * @param  list<int>  $orderIds
     * @return array<int, list<int>>
     */
    protected function receiptLayerIds(int $companyId, array $orderIds): array
    {
        return ValuationLayer::query()->withoutGlobalScopes()->toBase()
            ->join('inventories_moves', 'inventories_moves.id', '=', 'inventories_valuation_layers.move_id')
            ->join('purchases_order_lines', 'purchases_order_lines.id', '=', 'inventories_moves.purchase_order_line_id')
            ->where('inventories_valuation_layers.company_id', $companyId)
            ->whereIn('purchases_order_lines.order_id', $orderIds)
            ->where('inventories_valuation_layers.kind', ValuationLayer::RECEIPT)
            ->orderBy('inventories_valuation_layers.id')
            ->get(['inventories_valuation_layers.id', 'inventories_valuation_layers.product_id'])
            ->groupBy('product_id')
            ->map(fn ($rows): array => $rows->pluck('id')->map(fn ($id): int => (int) $id)->all())
            ->all();
    }

    /**
     * @param  list<int>  $orderIds
     * @return Collection<int, Order>
     */
    protected function chosenOrders(int $companyId, array $orderIds): Collection
    {
        $orders = $this->receivedOrders($companyId)->whereIn('id', array_map('intval', $orderIds))->values();

        if ($orders->isEmpty()) {
            throw ValidationException::withMessages(['orders' => __(self::LANG.'.errors.no-orders')]);
        }

        return $orders;
    }

    /**
     * The company's confirmed purchase orders with a receipt done, most
     * recent first, read past the scopes for that company.
     *
     * @return Collection<int, Order>
     */
    protected function receivedOrders(int $companyId): Collection
    {
        return Order::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('state', [OrderState::PURCHASE, OrderState::DONE])
            ->whereIn('id', DB::table('purchases_order_operations')
                ->join('inventories_operations', 'inventories_operations.id', '=', 'purchases_order_operations.inventory_operation_id')
                ->where('inventories_operations.state', OperationState::DONE->value)
                ->select('purchases_order_operations.purchase_order_id'))
            ->with(['partner' => fn ($query) => $query->withoutGlobalScopes()])
            ->orderByDesc('id')
            ->limit(200)
            ->get();
    }

    protected function billApplies(Move $bill): bool
    {
        return $bill->move_type === MoveType::IN_INVOICE
            && $bill->state === MoveState::POSTED
            && $this->companyApplies((int) $bill->company_id);
    }

    protected function expenseApplies(AccountExpense $expense): bool
    {
        return $expense->move_id !== null
            && ! $expense->trashed()
            && $this->companyApplies((int) $expense->company_id);
    }

    protected function companyApplies(int $companyId): bool
    {
        return Package::isPluginInstalled('inventories')
            && StockValuation::isPerpetual($companyId)
            // The company's own grant, not the actor's.
            && PluginEntitlement::enabledForCompany('purchases', $companyId);
    }

    protected function validSplit(?string $split): string
    {
        return in_array($split, LandedCost::SPLIT_METHODS, true) ? $split : LandedCost::SPLIT_BY_VALUE;
    }

    /** Lines already in an active landed cost (one active landed cost per line). */
    protected function activeLineIds()
    {
        return LandedCost::withoutGlobalScopes()->whereNull('reversed_at')->select('bill_line_id');
    }
}
