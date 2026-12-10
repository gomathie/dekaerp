<?php

namespace Systems365\Fleet\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Support\Enums\NavigationGroup;

class Fleet extends Cluster
{
    // Was logistics/fleet; routes/web.php redirects the old address (F0).
    protected static ?string $slug = 'fleet';

    protected static ?int $navigationSort = 1;

    /**
     * Hidden for companies that haven't switched Fleet on. FleetAccess
     * reads the company's grant first, then its own switch.
     */
    public static function canAccess(): bool
    {
        return FleetAccess::enabledForCurrent();
    }

    public static function getNavigationLabel(): string
    {
        return __('fleet::filament/clusters/fleet.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Fleet;
    }
}
