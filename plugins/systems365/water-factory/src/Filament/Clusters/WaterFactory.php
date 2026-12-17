<?php

namespace Systems365\WaterFactory\Filament\Clusters;

use Filament\Clusters\Cluster;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

class WaterFactory extends Cluster
{
    protected static ?string $slug = 'water-factory';

    protected static ?int $navigationSort = 2;

    /**
     * Hidden for companies that have not switched the workspace on.
     * WaterFactoryAccess reads the grant first, then the company switch.
     */
    public static function canAccess(): bool
    {
        return WaterFactoryAccess::enabledForCurrent();
    }

    public static function getNavigationLabel(): string
    {
        return __('water-factory::filament/clusters/water-factory.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::WaterFactory;
    }
}
