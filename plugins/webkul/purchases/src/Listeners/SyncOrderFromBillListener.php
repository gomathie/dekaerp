<?php

namespace Webkul\Purchase\Listeners;

use Webkul\Account\Events\MoveCancelled;
use Webkul\Account\Events\MoveConfirmed;
use Webkul\Account\Events\MoveDrafted;
use Webkul\PluginManager\Package;
use Webkul\Purchase\Services\OrderFromBill;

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
