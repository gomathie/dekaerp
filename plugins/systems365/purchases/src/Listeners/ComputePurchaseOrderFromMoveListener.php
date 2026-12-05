<?php

namespace Systems365\Purchase\Listeners;

use Systems365\Account\Events\MoveCancelled;
use Systems365\Account\Events\MoveConfirmed;
use Systems365\Account\Events\MoveDrafted;
use Systems365\Account\Events\MoveReversed;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Facades\PurchaseOrder as PurchaseOrderFacade;
use Systems365\Purchase\Models\Order;

class ComputePurchaseOrderFromMoveListener
{
    public function handle(MoveConfirmed|MoveCancelled|MoveDrafted|MoveReversed $event): void
    {
        if (! Package::isPluginInstalled('purchases')) {
            return;
        }

        Order::query()
            ->whereHas('accountMoves', fn ($query) => $query->whereKey($event->move->id))
            ->get()
            ->each(fn (Order $order) => PurchaseOrderFacade::computePurchaseOrder($order));
    }
}
