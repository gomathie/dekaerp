<?php

namespace Systems365\TimeOff\Filament\Clusters\Configurations\Resources\ActivityTypeResource\Pages;

use Systems365\Support\Filament\Resources\ActivityTypeResource\Pages\EditActivityType as BaseEditActivityType;
use Systems365\TimeOff\Filament\Clusters\Configurations\Resources\ActivityTypeResource;

class EditActivityType extends BaseEditActivityType
{
    protected static string $resource = ActivityTypeResource::class;

    protected static ?string $pluginName = 'time-off';

    public function getSubNavigation(): array
    {
        if (filled($cluster = static::getCluster())) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return [];
    }
}
