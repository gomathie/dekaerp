<?php

namespace Systems365\TimeOff\Filament\Clusters\Configurations\Resources\ActivityTypeResource\Pages;

use Systems365\Support\Filament\Resources\ActivityTypeResource\Pages\ViewActivityType as BaseViewActivityType;
use Systems365\TimeOff\Filament\Clusters\Configurations\Resources\ActivityTypeResource;

class ViewActivityType extends BaseViewActivityType
{
    protected static string $resource = ActivityTypeResource::class;

    public function getSubNavigation(): array
    {
        if (filled($cluster = static::getCluster())) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return [];
    }
}
