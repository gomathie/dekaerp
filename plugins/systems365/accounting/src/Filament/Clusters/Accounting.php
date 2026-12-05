<?php

namespace Systems365\Accounting\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;

class Accounting extends Cluster
{
    protected static ?string $slug = 'accounting/accounting';

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/clusters/accounting.navigation.title');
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
