<?php

namespace Systems365\Sale\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Systems365\Account\Models\Move;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Facades\SaleOrder as SaleOrderFacade;
use Systems365\Sale\Models\Order;
use Systems365\Sale\Support\SalesAccess;
use Throwable;

/**
 * A draft invoice made from a sales order, then deleted (production,
 * 2026-11-25): the delete cascades away the order's invoice links, but
 * nothing recomputed the order, so it stayed "Invoiced" with no invoice
 * behind it and its delivery kept reserving stock.
 *
 * User decision: the order is always recomputed (back to "To invoice"), and
 * the delete confirmation asks whether to cancel the order and its delivery
 * too. Yes goes through OrderWorkflow::cancel() with no mail; No keeps the
 * order to invoice later. Only someone allowed to change the order is asked.
 *
 * Bound per request: the links are read before the delete and used after it.
 */
class DeletedInvoiceOrders
{
    /** @var array<int, array{company_id: int, orders: list<int>}> */
    protected array $linksByInvoice = [];

    /**
     * Orders the invoice was made from. Read past the scopes: a listener
     * runs as whoever acted, and a scoped read silently finds nothing.
     *
     * @return Collection<int, Order>
     */
    public function ordersOf(Move $invoice): Collection
    {
        return Order::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereHas('accountMoves', fn ($query) => $query->withoutGlobalScopes()->whereKey($invoice->getKey()))
            ->orderBy('id')
            ->get();
    }

    /**
     * Confirmed orders of these invoices that the acting user may cancel.
     *
     * @param  iterable<Move>  $invoices
     * @return Collection<int, Order>
     */
    public function cancellableOrders(iterable $invoices): Collection
    {
        $orders = new Collection;

        foreach ($invoices as $invoice) {
            foreach ($this->ordersOf($invoice) as $order) {
                if ($this->mayCancel($order, (int) $invoice->company_id)) {
                    $orders->put($order->getKey(), $order);
                }
            }
        }

        return $orders->values();
    }

    /**
     * Before the delete: what the cascade is about to remove.
     */
    public function remember(Move $invoice): void
    {
        $orderIds = $this->ordersOf($invoice)->modelKeys();

        if ($orderIds !== []) {
            $this->linksByInvoice[$invoice->getKey()] = [
                'company_id' => (int) $invoice->company_id,
                'orders'     => $orderIds,
            ];
        }
    }

    /**
     * After the delete: the orders read their invoiced quantities again,
     * now without the deleted invoice.
     */
    public function recompute(Move $invoice): void
    {
        $orderIds = $this->linksByInvoice[$invoice->getKey()]['orders'] ?? [];

        Order::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereIn('id', $orderIds)
            ->get()
            // OrderCalculator reads the order's lines, invoices and deliveries
            // past the ownership scope, so a restricted user's delete does not
            // crash the recompute (2026-11-26).
            ->each(fn (Order $order) => SaleOrderFacade::computeSaleOrder($order));
    }

    /**
     * "Yes, also cancel" in the delete confirmation. Only orders of invoices
     * deleted in this request are reached (the links read before the
     * delete), and each is checked again: still confirmed, same company, and
     * one the acting user may change. The answer itself names no order, so
     * it cannot be pointed at another one.
     *
     * @param  list<int|string>  $deletedInvoiceIds
     * @return list<string> names of the orders cancelled
     */
    public function cancelOrdersOf(array $deletedInvoiceIds): array
    {
        $cancelled = [];

        foreach (array_unique(array_map('intval', $deletedInvoiceIds)) as $invoiceId) {
            $links = $this->linksByInvoice[$invoiceId] ?? null;

            if (! $links) {
                continue;
            }

            foreach (Order::withoutGlobalScopes()->whereNull('deleted_at')->whereIn('id', $links['orders'])->get() as $order) {
                if (! $this->mayCancel($order, $links['company_id'])) {
                    continue;
                }

                try {
                    // No data: the plain cancel, which sends the customer
                    // nothing, and cancels the order's open deliveries.
                    app(OrderWorkflow::class)->cancel($order);
                    $cancelled[] = $order->name;
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        }

        return $cancelled;
    }

    protected function mayCancel(Order $order, int $invoiceCompanyId): bool
    {
        return $order->state === OrderState::SALE
            // The invoice's own company: the order was read past the scopes.
            && (int) $order->company_id === $invoiceCompanyId
            && SalesAccess::enabledForCompany((int) $order->company_id)
            && Gate::allows('update', $order);
    }
}
