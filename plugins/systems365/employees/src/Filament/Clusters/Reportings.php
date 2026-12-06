<?php

namespace Systems365\Employee\Filament\Clusters;

use Filament\Clusters\Cluster;
use Filament\Panel;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;

class Reportings extends Cluster
{
    protected static ?int $navigationSort = 3;

    public static function getSlug(?Panel $panel = null): string
    {
        return 'employees/reportings';
    }

    public static function getNavigationLabel(): string
    {
        return __('employees::filament/clusters/reportings.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Employee;
    }

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('employees');
    }
}
