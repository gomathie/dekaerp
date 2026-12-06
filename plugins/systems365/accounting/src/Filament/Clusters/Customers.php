<?php

namespace Systems365\Accounting\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;

class Customers extends Cluster
{
    protected static ?string $slug = 'accounting/customers';

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/clusters/customers.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Accounting;
    }

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('accounting');
    }
}
