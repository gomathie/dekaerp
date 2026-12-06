<?php

namespace Systems365\Logistics\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Support\Enums\NavigationGroup;

class Fleet extends Cluster
{
    protected static ?string $slug = 'logistics/fleet';

    protected static ?int $navigationSort = 2;

    /**
     * Hidden for companies that haven't switched Logistics on.
     */
    public static function canAccess(): bool
    {
        return LogisticsAccess::enabledForCurrent();
    }

    public static function getNavigationLabel(): string
    {
        return __('logistics::filament/clusters/fleet.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Logistics;
    }
}
