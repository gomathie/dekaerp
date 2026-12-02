<?php

namespace Webkul\Purchase\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Webkul\Account\Enums\DisplayType;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Enums\MoveType;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\MoveLine;
use Webkul\Inventory\Enums\OperationState;
use Webkul\Inventory\Models\ValuationLayer;
use Webkul\Inventory\Services\StockValuation;
use Webkul\Invoice\Models\Bill;
use Webkul\PluginManager\Package;
use Webkul\PluginManager\Support\PluginEntitlement;
use Webkul\Product\Models\Product;
use Webkul\Purchase\Enums\OrderState;
use Webkul\Purchase\Models\LandedCost;
use Webkul\Purchase\Models\Order;

/**
 * Landed costs (I2, docs/planned/04-inventory-plan.md; user 2026-12-02):
 * freight, duty and clearing on a supplier bill are added to the stock cost
 * of the goods of the shipment they belong to. A shipment is a purchase
 * order: every order carries its own landed costs. The cost is shared
 * between the order's received products by their received value (user:
 * "by value"), then each product's share is split, like a price difference,
 * between units still in stock (stock value, average cost) and units
 * already sold (Cost of Goods Sold).
 *
 * The bill line was booked to an expense account; adding it to stock cost
 * credits that account, so the charge is counted once. Resetting or
 * cancelling the bill takes every landed cost of it back (reverseForBill()).
 *
 * Every guard is repeated here, not only on the screen: the super-admin
 * Gate::before skips policies, and nothing else stands between a request
 * and the books. Reads are scope-free and filtered by the bill's company.
 */
class LandedCosts
{
    public const LANG = 'purchases::filament/contributions/bill.landed-cost';

    /**
     * Whether "Add to stock cost" applies to this bill at all: a posted
     * vendor bill, in a company that values stock as it moves and has
     * Purchases, with a line that can still be added.
     */
    public function offered(Move $bill): bool
    {
        return $this->appliesTo($bill) && $this->chargeLines($bill)->isNotEmpty();
    }

    /** Whether the signed-in user may add landed costs to this bill. */
    public function mayApply(Move $bill): bool
    {
        $user = Auth::user();
        $policyBill = Bill::withoutGlobalScopes()->find($bill->getKey());

        return $user !== null && $policyBill !== null && $user->can('update', $policyBill);
    }

    /**
     * Bill lines that can become landed costs: charges, not goods (a line
     * without a product, or with a product that is not stocked), with an
     * amount, not already added.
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
            ->whereNotIn('id', LandedCost::withoutGlobalScopes()->whereNull('reversed_at')->select('bill_line_id'))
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
     * Shipments the cost can go to: the company's confirmed purchase orders
     * with goods received. The bill's own orders are listed first.
     *
     * @return array<int, string>
     */
    public function shipmentOptions(Move $bill): array
    {
        $own = $this->ownOrderIds($bill);

        return $this->receivedOrders((int) $bill->company_id)
            ->sortBy(fn (Order $order): int => in_array($order->getKey(), $own, true) ? 0 : 1, SORT_REGULAR)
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

    /**
     * Add the chosen bill lines to the stock cost of the chosen shipments.
     *
     * @param  list<int>  $lineIds
     * @param  list<int>  $orderIds
     * @return Collection<int, LandedCost>
     */
    public function apply(Move $bill, array $lineIds, array $orderIds): Collection
    {
        if (! $this->appliesTo($bill)) {
            throw ValidationException::withMessages(['landed_cost' => __(self::LANG.'.errors.not-available')]);
        }

        if (! $this->mayApply($bill)) {
            throw ValidationException::withMessages(['landed_cost' => __(self::LANG.'.errors.not-allowed')]);
        }

        return DB::transaction(function () use ($bill, $lineIds, $orderIds): Collection {
            // One landed cost at a time per bill: a double click must not add
            // the same line twice.
            Move::withoutGlobalScopes()->whereKey($bill->getKey())->lockForUpdate()->first();

            $lines = $this->chargeLines($bill)->whereIn('id', array_map('intval', $lineIds))->values();

            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['lines' => __(self::LANG.'.errors.no-lines')]);
            }

            $orders = $this->receivedOrders((int) $bill->company_id)->whereIn('id', array_map('intval', $orderIds))->values();

            if ($orders->isEmpty()) {
                throw ValidationException::withMessages(['orders' => __(self::LANG.'.errors.no-orders')]);
            }

            $received = $this->receivedValues((int) $bill->company_id, $orders->modelKeys());
            $totalValue = (float) $received->sum('value');

            if ($totalValue <= 0) {
                throw ValidationException::withMessages(['orders' => __(self::LANG.'.errors.no-goods')]);
            }

            $label = __(self::LANG.'.entry', ['bill' => $bill->name, 'orders' => $orders->pluck('name')->implode(', ')]);
            $created = collect();

            foreach ($lines as $line) {
                $amount = round((float) $line->balance, 2);

                $landedCost = new LandedCost([
                    'bill_id'      => $bill->getKey(),
                    'bill_line_id' => $line->getKey(),
                    'account_id'   => $line->account_id,
                    'amount'       => $amount,
                    'split_method' => LandedCost::SPLIT_BY_VALUE,
                    'creator_id'   => Auth::id(),
                ]);
                // The bill's company, never the acting user's.
                $landedCost->company_id = $bill->company_id;
                $landedCost->save();
                $landedCost->orders()->sync($orders->modelKeys());

                $moveId = app(StockValuation::class)->recordLandedCost(
                    companyId: (int) $bill->company_id,
                    landedCostId: (int) $landedCost->getKey(),
                    products: $this->shares($received, $totalValue, $amount),
                    creditAccountId: (int) $line->account_id,
                    date: $bill->date ?? now(),
                    label: $label,
                );

                $landedCost->forceFill(['account_move_id' => $moveId])->save();
                $created->push($landedCost);
            }

            return $created;
        });
    }

    /**
     * The bill was reset to draft or cancelled: its charges are no longer
     * booked, so every landed cost made from it is taken back, dated today
     * (the bill's own month may be locked by then).
     */
    public function reverseForBill(Move $bill): void
    {
        if (! Package::isPluginInstalled('inventories')) {
            return;
        }

        $active = LandedCost::withoutGlobalScopes()
            ->where('company_id', $bill->company_id)
            ->where('bill_id', $bill->getKey())
            ->whereNull('reversed_at')
            ->get();

        foreach ($active as $landedCost) {
            DB::transaction(function () use ($landedCost, $bill): void {
                app(StockValuation::class)->reverseLandedCost(
                    companyId: (int) $landedCost->company_id,
                    landedCostId: (int) $landedCost->getKey(),
                    creditAccountId: (int) $landedCost->account_id,
                    date: now(),
                    label: __(self::LANG.'.reversed', ['bill' => $bill->name]),
                );

                $landedCost->forceFill(['reversed_at' => now()])->save();
            });
        }
    }

    /**
     * Landed costs still in force on a bill, with their shipments, for the
     * bill view.
     *
     * @return Collection<int, LandedCost>
     */
    public function activeFor(Move $bill): Collection
    {
        return LandedCost::withoutGlobalScopes()
            ->where('company_id', $bill->company_id)
            ->where('bill_id', $bill->getKey())
            ->whereNull('reversed_at')
            ->with(['orders' => fn ($query) => $query->withoutGlobalScopes()])
            ->orderBy('id')
            ->get();
    }

    protected function appliesTo(Move $bill): bool
    {
        return $bill->move_type === MoveType::IN_INVOICE
            && $bill->state === MoveState::POSTED
            && Package::isPluginInstalled('inventories')
            && StockValuation::isPerpetual((int) $bill->company_id)
            // The company's own grant, not the actor's.
            && PluginEntitlement::enabledForCompany('purchases', (int) $bill->company_id);
    }

    /**
     * Each product's share of the amount by received value, and its received
     * quantity. The last product takes the rounding remainder, so the shares
     * add up to the amount exactly.
     *
     * @return array<int, array{0: float, 1: float}>
     */
    protected function shares(Collection $received, float $totalValue, float $amount): array
    {
        $shares = [];
        $left = $amount;
        $last = $received->keys()->last();

        foreach ($received as $productId => $row) {
            $share = $productId === $last ? round($left, 2) : round($amount * (float) $row['value'] / $totalValue, 2);
            $left -= $share;
            $shares[$productId] = [$share, (float) $row['quantity']];
        }

        return $shares;
    }

    /**
     * What the shipments' receipts booked per product (value and quantity),
     * net of returns to the vendor, from the valuation layers of the
     * company: the cost basis the landed cost is shared on.
     *
     * @param  list<int>  $orderIds
     * @return Collection<int, array{value: float, quantity: float}>
     */
    protected function receivedValues(int $companyId, array $orderIds): Collection
    {
        return ValuationLayer::query()->withoutGlobalScopes()
            ->join('inventories_moves', 'inventories_moves.id', '=', 'inventories_valuation_layers.move_id')
            ->join('purchases_order_lines', 'purchases_order_lines.id', '=', 'inventories_moves.purchase_order_line_id')
            ->where('inventories_valuation_layers.company_id', $companyId)
            ->whereIn('purchases_order_lines.order_id', $orderIds)
            ->whereIn('inventories_valuation_layers.kind', [ValuationLayer::RECEIPT, ValuationLayer::RETURN_OUT])
            ->groupBy('inventories_valuation_layers.product_id')
            ->orderBy('inventories_valuation_layers.product_id')
            ->selectRaw('inventories_valuation_layers.product_id as product_id, SUM(inventories_valuation_layers.value) as value, SUM(inventories_valuation_layers.quantity) as quantity')
            ->get()
            ->filter(fn ($row): bool => (float) $row->value > 0)
            ->mapWithKeys(fn ($row): array => [(int) $row->product_id => ['value' => (float) $row->value, 'quantity' => (float) $row->quantity]]);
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

    /** @return list<int> Orders the bill belongs to (attached, or through its lines). */
    protected function ownOrderIds(Move $bill): array
    {
        $attached = DB::table('purchases_order_account_moves')->where('move_id', $bill->getKey())->pluck('order_id');
        $fromLines = DB::table('purchases_order_lines')
            ->whereIn('id', MoveLine::withoutGlobalScopes()->where('move_id', $bill->getKey())->whereNotNull('purchase_order_line_id')->select('purchase_order_line_id'))
            ->pluck('order_id');

        return $attached->merge($fromLines)->map(fn ($id): int => (int) $id)->unique()->values()->all();
    }
}
