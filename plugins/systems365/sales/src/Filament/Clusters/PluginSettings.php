<?php

namespace Systems365\Sale\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\Sale\Support\SalesAccess;
use Systems365\Support\Enums\NavigationGroup;

class PluginSettings extends Cluster
{
    public static function canAccess(): bool
    {
        return SalesAccess::enabledForCurrent();
    }

    protected static ?string $slug = 'sale/settings';

    protected static ?int $navigationSort = 5;

    public static function getNavigationLabel(): string
    {
        return __('sales::app.navigation.settings.label');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Sale;
    }
}
