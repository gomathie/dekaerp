<?php

namespace Systems365\Sale\Listeners;

use Illuminate\Support\Facades\DB;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Events\MoveCancelled;
use Systems365\Account\Events\MoveConfirmed;
use Systems365\Account\Events\MoveDrafted;
use Systems365\Account\Events\MoveReversed;
use Systems365\Account\Models\Move;
use Systems365\PluginManager\Package;
use Systems365\Sale\Facades\SaleOrder as SaleOrderFacade;
use Systems365\Sale\Models\Order;

class ComputeSaleOrderFromMoveListener
{
    public function handle(MoveConfirmed|MoveCancelled|MoveDrafted|MoveReversed $event): void
    {
        if (! Package::isPluginInstalled('sales')) {
            return;
        }

        if ($event instanceof MoveReversed) {
            $this->copyInvoiceLinksToReversal($event->move);
        }

        // A credit note is not attached to the order (that would take it out
        // of DirectInvoices and change the sales figures); its lines are
        // linked to the order lines instead. UF-047 (upstream #1924): so its
        // confirm, cancel or reset found no order, and a credit note lowered
        // before Confirm left the order at "invoiced 0", offering to invoice
        // again. The orders of the invoice it reverses are recomputed too.
        $moveIds = array_values(array_filter([$event->move->id, $event->move->reversed_entry_id]));

        // Read past the scopes, by this invoice's own key: run for a user who
        // sees only their own records, the scoped read found no order and the
        // order kept its old invoice status (2026-11-26).
        Order::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereHas('accountMoves', fn ($query) => $query->withoutGlobalScopes()->whereKey($moveIds))
            ->get()
            ->each(fn (Order $order) => SaleOrderFacade::computeSaleOrder($order));
    }

    protected function copyInvoiceLinksToReversal(Move $origin): void
    {
        $reversal = Move::query()
            ->where('reversed_entry_id', $origin->id)
            ->orderByDesc('id')
            ->first();

        if (! $reversal) {
            return;
        }

        $originLines = $origin->lines()->where('display_type', DisplayType::PRODUCT)->orderBy('id')->get();
        $reversalLines = $reversal->lines()->where('display_type', DisplayType::PRODUCT)->orderBy('id')->get();

        foreach ($originLines as $index => $originLine) {
            $reversalLine = $reversalLines[$index] ?? null;

            if (! $reversalLine) {
                continue;
            }

            $orderLineIds = DB::table('sales_order_line_invoices')
                ->where('invoice_line_id', $originLine->id)
                ->pluck('order_line_id');

            foreach ($orderLineIds as $orderLineId) {
                DB::table('sales_order_line_invoices')->updateOrInsert([
                    'order_line_id'   => $orderLineId,
                    'invoice_line_id' => $reversalLine->id,
                ]);
            }
        }
    }
}
