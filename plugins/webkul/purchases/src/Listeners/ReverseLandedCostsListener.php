<?php

namespace Webkul\Purchase\Listeners;

use Webkul\Account\Enums\MoveType;
use Webkul\Account\Events\MoveCancelled;
use Webkul\Account\Events\MoveDrafted;
use Webkul\PluginManager\Package;
use Webkul\Purchase\Services\LandedCosts;

/**
 * A bill reset to draft or cancelled no longer books its freight, duty or
 * clearing, so the landed costs made from it are taken back
 * (LandedCosts::reverseForBill()); otherwise stock value would keep a cost
 * the books no longer carry.
 */
class ReverseLandedCostsListener
{
    public function handle(MoveDrafted|MoveCancelled $event): void
    {
        if (! Package::isPluginInstalled('purchases') || $event->move->move_type !== MoveType::IN_INVOICE) {
            return;
        }

        app(LandedCosts::class)->reverseForBill($event->move);
    }
}
