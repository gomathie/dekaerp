<?php

namespace Systems365\Manufacturing\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;

class Products extends Cluster
{
    protected static ?string $slug = 'manufacturing/products';

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('manufacturing::filament/clusters/products.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Manufacturing;
    }

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('manufacturing');
    }
}
