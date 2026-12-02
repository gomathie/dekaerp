<?php

namespace Webkul\Purchase\Listeners;

use Webkul\Account\Events\MoveCancelled;
use Webkul\Account\Events\MoveConfirmed;
use Webkul\Account\Events\MoveDrafted;
use Webkul\Inventory\Events\OperationDone;
use Webkul\PluginManager\Package;
use Webkul\Purchase\Services\BillPriceDifference;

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
