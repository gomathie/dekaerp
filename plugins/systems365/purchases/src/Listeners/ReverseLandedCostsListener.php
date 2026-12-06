<?php

namespace Systems365\Purchase\Listeners;

use Systems365\Account\Events\MoveCancelled;
use Systems365\Account\Events\MoveDrafted;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Services\LandedCosts;

/**
 * A bill reset to draft or cancelled, or an expense edited or deleted (its
 * entry is reset), no longer books its freight, duty or clearing, so the
 * landed costs made from it are taken back (LandedCosts::reverseFor());
 * otherwise stock value would keep a cost the books no longer carry.
 */
class ReverseLandedCostsListener
{
    public function handle(MoveDrafted|MoveCancelled $event): void
    {
        if (! Package::isPluginInstalled('purchases')) {
            return;
        }

        app(LandedCosts::class)->reverseFor($event->move);
    }
}
