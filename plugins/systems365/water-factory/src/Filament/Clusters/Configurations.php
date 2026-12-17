<?php

namespace Systems365\WaterFactory\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

class Configurations extends Cluster
{
    protected static ?string $slug = 'water-factory/configurations';

    protected static ?int $navigationSort = 10;

    /**
     * Open before the company switches the workspace on (that is where it
     * is switched on), but only for a company granted water-factory.
     */
    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent(WaterFactoryAccess::PLUGIN);
    }

    public static function getNavigationLabel(): string
    {
        return __('water-factory::filament/clusters/configurations.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::WaterFactory;
    }
}
