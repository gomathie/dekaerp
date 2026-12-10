<?php

namespace Systems365\Logistics\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;

class Configurations extends Cluster
{
    protected static ?string $slug = 'logistics/configurations';

    protected static ?int $navigationSort = 5;

    /**
     * Open before the company switches Logistics on (that is where it is
     * switched on), but only for a company granted Logistics: without this a
     * plan without Logistics still showed it in the menu (U136, 2026-12-10).
     */
    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('logistics');
    }

    public static function getNavigationLabel(): string
    {
        return __('logistics::filament/clusters/configurations.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Logistics;
    }
}
