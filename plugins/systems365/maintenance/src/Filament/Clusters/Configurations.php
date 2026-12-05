<?php

namespace Systems365\Maintenance\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;

class Configurations extends Cluster
{
    protected static ?string $slug = 'maintenance/configurations';

    protected static ?int $navigationSort = 0;

    public static function getNavigationLabel(): string
    {
        return __('maintenance::filament/clusters/configurations.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Maintenance;
    }

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('maintenance');
    }
}
