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

        // Read past the scopes, by this invoice's own key: run for a user who
        // sees only their own records, the scoped read found no order and the
        // order kept its old invoice status (2026-11-26).
        Order::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereHas('accountMoves', fn ($query) => $query->withoutGlobalScopes()->whereKey($event->move->id))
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
