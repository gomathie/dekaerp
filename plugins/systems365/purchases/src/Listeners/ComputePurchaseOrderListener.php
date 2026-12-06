<?php

namespace Systems365\Purchase\Listeners;

use Systems365\Inventory\Events\OperationBackOrdered;
use Systems365\Inventory\Events\OperationDone;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Facades\PurchaseOrder as PurchaseOrderFacade;

class ComputePurchaseOrderListener
{
    public function handle(OperationDone|OperationBackOrdered $event): void
    {
        if (! Package::isPluginInstalled('purchases')) {
            return;
        }

        foreach ($event->operation->purchaseOrders as $purchaseOrder) {
            PurchaseOrderFacade::computePurchaseOrder($purchaseOrder);
        }
    }
}
