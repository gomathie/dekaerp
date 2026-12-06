<?php

namespace Systems365\Purchase\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Models\Operation;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Facades\PurchaseOrder;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Models\PurchaseOrder as PurchaseOrderModel;
use Systems365\Purchase\Support\PurchasesAccess;
use Throwable;

/**
 * "Goods received" on a purchase order (TRACE365, user 2026-11-30): one tick
 * validates the order's open receipts, so stock rises without opening the
 * receipt in Inventory.
 *
 * Every guard is repeated here, not only on the screen: the super-admin
 * Gate::before skips policies, and the API or a job may call this directly.
 * A receipt the warehouse cannot complete as it stands (a lot or serial
 * number still to enter) is left open and named, never forced.
 */
class GoodsReceiver
{
    /**
     * @return array{received: int, left_open: list<string>}
     */
    public function receive(Order $order): array
    {
        PurchasesAccess::assertForCompany((int) $order->company_id);

        if (! in_array($order->state, [OrderState::PURCHASE, OrderState::DONE], true)) {
            throw ValidationException::withMessages([
                'order' => __('purchases::filament/admin/clusters/orders/resources/order/actions/goods-received.errors.not-confirmed'),
            ]);
        }

        $user = Auth::user();

        // The policy is registered on PurchaseOrder, not its base Order: asking
        // with an Order finds no policy and would refuse everyone.
        $policyRecord = $order instanceof PurchaseOrderModel ? $order : PurchaseOrderModel::withoutGlobalScopes()->find($order->getKey());

        if ($user && (! $policyRecord || ! $user->can('update', $policyRecord))) {
            throw ValidationException::withMessages([
                'order' => __('purchases::filament/admin/clusters/orders/resources/order/actions/goods-received.errors.not-allowed'),
            ]);
        }

        return $this->completeReceipts($order);
    }

    /**
     * Receives an order made from a confirmed vendor bill (OrderFromBill).
     * The person confirming the bill may not hold the purchase order's update
     * permission, and the order is theirs only by derivation: the confirmed
     * bill is the authority. Module and state checks stay.
     *
     * @return array{received: int, left_open: list<string>}
     */
    public function receiveFromBill(Order $order): array
    {
        PurchasesAccess::assertForCompany((int) $order->company_id);

        if (! in_array($order->state, [OrderState::PURCHASE, OrderState::DONE], true)) {
            return ['received' => 0, 'left_open' => []];
        }

        return $this->completeReceipts($order);
    }

    /**
     * @return array{received: int, left_open: list<string>}
     */
    protected function completeReceipts(Order $order): array
    {
        if (! Package::isPluginInstalled('inventories')) {
            return ['received' => 0, 'left_open' => []];
        }

        $received = 0;
        $leftOpen = [];

        foreach ($this->openReceipts($order) as $receipt) {
            try {
                // Each receipt in its own transaction: one that cannot be
                // completed must not undo the ones already received.
                DB::transaction(fn () => Inventory::completeTransfer($receipt));
                $received++;
            } catch (Throwable $exception) {
                if (! $exception instanceof ValidationException) {
                    report($exception);
                }

                $leftOpen[] = (string) $receipt->name;
            }
        }

        PurchaseOrder::computePurchaseOrder($order->refresh());

        return ['received' => $received, 'left_open' => $leftOpen];
    }

    public function hasOpenReceipts(Order $order): bool
    {
        return Package::isPluginInstalled('inventories') && $this->openReceipts($order)->isNotEmpty();
    }

    /**
     * Read past the global scopes by the order's own link, in the order's
     * company: a scoped relation hides receipts from a user restricted to
     * their own records, and the receipt would then silently stay open.
     */
    protected function openReceipts(Order $order)
    {
        $ids = DB::table('purchases_order_operations')
            ->where('purchase_order_id', $order->getKey())
            ->pluck('inventory_operation_id');

        return Operation::withoutGlobalScopes()
            ->whereKey($ids)
            ->where('company_id', $order->company_id)
            ->whereNotIn('state', [OperationState::DONE, OperationState::CANCELED, OperationState::DRAFT])
            ->orderBy('id')
            ->get();
    }
}
