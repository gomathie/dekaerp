<?php

namespace Systems365\Sale\Listeners;

use Systems365\Account\Events\MoveCancelled;
use Systems365\Account\Events\MoveConfirmed;
use Systems365\Account\Events\MoveDrafted;
use Systems365\PluginManager\Package;
use Systems365\Sale\Services\OrderFromInvoice;

/**
 * Keeps the sales order made from an invoice ("Create sales order") in step
 * with that invoice: made on confirm, cancelled on cancel or reset to draft.
 */
class SyncOrderFromInvoiceListener
{
    public function handle(MoveConfirmed|MoveCancelled|MoveDrafted $event): void
    {
        if (! Package::isPluginInstalled('sales')) {
            return;
        }

        $service = app(OrderFromInvoice::class);

        if ($event instanceof MoveConfirmed) {
            $service->handleConfirmed($event->move);

            return;
        }

        $service->handleUndone($event->move);
    }
}
