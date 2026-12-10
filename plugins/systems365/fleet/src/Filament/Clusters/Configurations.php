<?php

namespace Systems365\Fleet\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;

class Configurations extends Cluster
{
    protected static ?string $slug = 'fleet/configurations';

    protected static ?int $navigationSort = 10;

    /**
     * Open before the company switches Fleet on (that is where it is switched
     * on), but only for a company granted Fleet (the U136 rule).
     */
    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent(FleetAccess::PLUGIN);
    }

    public static function getNavigationLabel(): string
    {
        return __('fleet::filament/clusters/configurations.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Fleet;
    }
}
