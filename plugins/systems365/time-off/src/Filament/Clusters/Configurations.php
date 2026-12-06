<?php

namespace Systems365\TimeOff\Filament\Clusters;

use Filament\Clusters\Cluster;
use Filament\Panel;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;

class Configurations extends Cluster
{
    protected static ?int $navigationSort = 5;

    public static function getSlug(?Panel $panel = null): string
    {
        return 'time-off/configurations';
    }

    public static function getNavigationLabel(): string
    {
        return __('time-off::filament/clusters/configuration.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::TimeOff;
    }

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('time-off');
    }
}
