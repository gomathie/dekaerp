<?php

namespace Systems365\Sale\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\Sale\Support\SalesAccess;
use Systems365\Support\Enums\NavigationGroup;

class Products extends Cluster
{
    public static function canAccess(): bool
    {
        return SalesAccess::enabledForCurrent();
    }

    protected static ?string $slug = 'sale/products';

    protected static ?int $navigationSort = 0;

    public static function getNavigationLabel(): string
    {
        return __('sales::filament/clusters/products.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Sale;
    }
}
