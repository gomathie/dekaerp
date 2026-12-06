<?php

namespace Systems365\Recruitment\Filament\Clusters;

use Filament\Clusters\Cluster;
use Filament\Panel;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;

class Configurations extends Cluster
{
    protected static ?int $navigationSort = 2;

    public static function getSlug(?Panel $panel = null): string
    {
        return 'recruitments/configurations';
    }

    public static function getNavigationLabel(): string
    {
        return __('recruitments::filament/clusters/configurations.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Recruitment;
    }

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('recruitments');
    }
}
