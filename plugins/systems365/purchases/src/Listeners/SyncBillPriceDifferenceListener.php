<?php

namespace Systems365\Purchase\Listeners;

use Systems365\Account\Events\MoveCancelled;
use Systems365\Account\Events\MoveConfirmed;
use Systems365\Account\Events\MoveDrafted;
use Systems365\Inventory\Events\OperationDone;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Services\BillPriceDifference;

/**
 * Keeps stock value in step with what supplier bills actually charged
 * (BillPriceDifference): on a bill posted, cancelled or reset, and on a
 * receipt completed after its bill.
 */
class SyncBillPriceDifferenceListener
{
    public function handle(MoveConfirmed|MoveCancelled|MoveDrafted|OperationDone $event): void
    {
        if (! Package::isPluginInstalled('purchases')) {
            return;
        }

        $service = app(BillPriceDifference::class);

        if ($event instanceof OperationDone) {
            $service->syncOperation($event->operation);

            return;
        }

        $service->syncBill($event->move);
    }
}
