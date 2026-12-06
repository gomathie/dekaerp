<?php

namespace Systems365\Purchase\Services;

use Illuminate\Support\Facades\DB;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\OperationType as OperationTypeKind;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Services\StockValuation;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Product\Models\Product;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Enums\QtyReceivedMethod;
use Systems365\Purchase\Facades\PurchaseOrder as PurchaseOrderFacade;
use Systems365\Purchase\Models\CompanySetting;
use Systems365\Purchase\Models\Order;
use Throwable;

/**
 * A vendor bill for stocked goods entered without a purchase order, in a
 * company that values stock as it moves (I1, 2026-12-02). The bill books the
 * goods to Stock Interim (Received); only a receipt moves them into stock
 * value. Without one, the goods never reach stock and Stock Interim keeps the
 * amount for ever. So confirming the bill makes a confirmed purchase order for
 * its stocked lines, linked to the bill (counted as billed, never billed
 * again), and receives it when the company's "Goods received" default is on.
 *
 * Periodic companies are untouched: their bills go to expense and nothing
 * reads stock value. A bill made from a purchase order is already linked and
 * is left alone, which is also what makes a re-confirmed bill idempotent.
 */
class OrderFromBill
{
    public function handleConfirmed(Move $bill): ?Order
    {
        if (! $this->applies($bill)) {
            return null;
        }

        $live = $this->liveOrder($bill);

        if ($live || $this->linkedToAnOrder($bill)) {
            return $live;
        }

        $lines = $this->stockedLines($bill);

        if ($lines->isEmpty()) {
            return null;
        }

        $operationTypeId = $this->receiptTypeId((int) $bill->company_id);

        // No receipt type means no warehouse for this company: nothing can be
        // received, so no order is made rather than one stuck for ever.
        if (! $operationTypeId) {
            return null;
        }

        $order = DB::transaction(fn (): Order => $this->createOrder($bill, $lines, $operationTypeId));

        if (CompanySetting::forCompany((int) $bill->company_id)->goods_received_on_confirm) {
            $this->receive($order);
        }

        return $order->refresh();
    }

    /**
     * Bill cancelled or reset to draft: the order it made is cancelled while
     * nothing has been received. Goods already in stock stay, and so does the
     * order, which then reads "to bill" so the difference stays visible.
     */
    public function handleUndone(Move $bill): void
    {
        $order = $this->liveOrder($bill);

        if (! $order || $order->origin !== $bill->name) {
            return;
        }

        $received = DB::table('purchases_order_operations')
            ->join('inventories_operations', 'inventories_operations.id', '=', 'purchases_order_operations.inventory_operation_id')
            ->where('purchases_order_operations.purchase_order_id', $order->getKey())
            ->where('inventories_operations.state', OperationState::DONE->value)
            ->exists();

        if ($received || ! PluginEntitlement::enabledForCompany('purchases', (int) $order->company_id)) {
            return;
        }

        app(OrderWorkflow::class)->cancel($order);
    }

    /**
     * The order this bill made, if it is still live. Read past the scopes by
     * the link: a listener runs as whoever confirmed, not as the bill's
     * company or owner.
     */
    public function liveOrder(Move $bill): ?Order
    {
        $ids = DB::table('purchases_order_account_moves')->where('move_id', $bill->getKey())->pluck('order_id');

        return Order::withoutGlobalScopes()
            ->whereKey($ids)
            ->where('company_id', $bill->company_id)
            ->where('state', '!=', OrderState::CANCELED)
            ->orderByDesc('id')
            ->first();
    }

    protected function applies(Move $bill): bool
    {
        return $bill->move_type === MoveType::IN_INVOICE
            && $bill->state === MoveState::POSTED
            && Package::isPluginInstalled('inventories')
            && StockValuation::isPerpetual((int) $bill->company_id)
            // The company's own grant, not the actor's: a Super Admin passes
            // PurchasesAccess for a company that does not have Purchases.
            && PluginEntitlement::enabledForCompany('purchases', (int) $bill->company_id);
    }

    /**
     * A bill whose lines point at a purchase order came from one (Biller), or
     * was matched to one by hand; its goods are received through that order.
     */
    protected function linkedToAnOrder(Move $bill): bool
    {
        return MoveLine::withoutGlobalScopes()
            ->where('move_id', $bill->getKey())
            ->whereNotNull('purchase_order_line_id')
            ->whereIn('purchase_order_line_id', DB::table('purchases_order_lines')
                ->join('purchases_orders', 'purchases_orders.id', '=', 'purchases_order_lines.order_id')
                ->where('purchases_orders.state', '!=', OrderState::CANCELED->value)
                ->select('purchases_order_lines.id'))
            ->exists();
    }

    protected function stockedLines(Move $bill)
    {
        $lines = MoveLine::withoutGlobalScopes()
            ->where('move_id', $bill->getKey())
            ->where('display_type', DisplayType::PRODUCT)
            ->whereNotNull('product_id')
            ->where('quantity', '>', 0)
            ->orderBy('id')
            ->get();

        $storable = Product::withoutGlobalScopes()
            ->whereKey($lines->pluck('product_id'))
            ->where('is_storable', true)
            ->pluck('id')
            ->all();

        return $lines->filter(fn (MoveLine $line): bool => in_array($line->product_id, $storable, true))->values();
    }

    /**
     * The company's receipt type, read scope-free for that company: the
     * screen helper reads through the session's company.
     */
    protected function receiptTypeId(int $companyId): ?int
    {
        return OperationType::withoutGlobalScopes()
            ->where('type', OperationTypeKind::INCOMING)
            ->whereHas('warehouse', fn ($query) => $query->withoutGlobalScopes()->where('company_id', $companyId))
            ->orderBy('id')
            ->value('id');
    }

    protected function createOrder(Move $bill, $lines, int $operationTypeId): Order
    {
        $order = Order::query()->create([
            'company_id'         => $bill->company_id,
            'partner_id'         => $bill->partner_id,
            'currency_id'        => $bill->currency_id,
            'fiscal_position_id' => $bill->fiscal_position_id,
            'payment_term_id'    => $bill->invoice_payment_term_id,
            'user_id'            => $bill->invoice_user_id ?? $bill->creator_id,
            'creator_id'         => $bill->creator_id,
            'ordered_at'         => $bill->invoice_date ?? now(),
            'origin'             => $bill->name,
            'partner_reference'  => $bill->ref,
            'operation_type_id'  => $operationTypeId,
            'state'              => OrderState::DRAFT,
        ]);

        foreach ($lines as $sort => $billLine) {
            // The receipt is valued at the order line's price, which ignores
            // the discount; the net price keeps receipt and bill equal, so
            // Stock Interim clears to zero.
            $netPrice = (float) $billLine->price_unit * (1 - ((float) ($billLine->discount ?? 0)) / 100);

            $orderLine = $order->lines()->create([
                'sort'                => $sort,
                'name'                => $billLine->name,
                'state'               => OrderState::DRAFT->value,
                'qty_received_method' => QtyReceivedMethod::STOCK_MOVE,
                'product_id'          => $billLine->product_id,
                'uom_id'              => $billLine->uom_id,
                'product_qty'         => $billLine->quantity,
                'product_uom_qty'     => $billLine->quantity,
                'price_unit'          => $netPrice,
                'discount'            => 0,
                'partner_id'          => $order->partner_id,
                'currency_id'         => $order->currency_id,
                'company_id'          => $order->company_id,
                'creator_id'          => $order->creator_id,
            ]);

            $orderLine->taxes()->sync($billLine->taxes()->allRelatedIds());

            // The bill line is this order line's bill: the order reads
            // "Fully billed" and Create Bill offers nothing more.
            MoveLine::withoutGlobalScopes()->whereKey($billLine->getKey())->update(['purchase_order_line_id' => $orderLine->getKey()]);
        }

        $order->accountMoves()->syncWithoutDetaching([$bill->getKey()]);

        $order = PurchaseOrderFacade::computePurchaseOrder($order->refresh());

        // The confirmed bill is the approval: the purchase has happened and
        // the money is owed. Order approval would park the order at "To
        // approve", with no receipt, and the goods would never reach stock.
        return app(OrderWorkflow::class)->approveFromBill($order);
    }

    /**
     * Each receipt in its own transaction; a receipt that cannot be completed
     * (a lot or serial number to enter) stays open for the warehouse, and the
     * bill stays confirmed.
     */
    protected function receive(Order $order): void
    {
        $receiver = app(GoodsReceiver::class);

        try {
            $receiver->receiveFromBill($order);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
