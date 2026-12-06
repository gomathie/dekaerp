<?php

namespace Systems365\Purchase\Listeners;

use Systems365\Account\Events\MoveCancelled;
use Systems365\Account\Events\MoveConfirmed;
use Systems365\Account\Events\MoveDrafted;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Services\OrderFromBill;

/**
 * Keeps the purchase order made from a vendor bill for stocked goods in step
 * with that bill: made and received on confirm, cancelled on cancel or reset
 * to draft while nothing has been received (OrderFromBill).
 */
class SyncOrderFromBillListener
{
    public function handle(MoveConfirmed|MoveCancelled|MoveDrafted $event): void
    {
        if (! Package::isPluginInstalled('purchases')) {
            return;
        }

        $service = app(OrderFromBill::class);

        if ($event instanceof MoveConfirmed) {
            $service->handleConfirmed($event->move);

            return;
        }

        $service->handleUndone($event->move);
    }
}
