<?php

namespace Systems365\TimeOff\Filament\Clusters\Configurations\Resources\ActivityTypeResource\Pages;

use Systems365\Support\Filament\Resources\ActivityTypeResource\Pages\ListActivityTypes as BaseListActivityTypes;
use Systems365\TimeOff\Filament\Clusters\Configurations\Resources\ActivityTypeResource;

class ListActivityTypes extends BaseListActivityTypes
{
    protected static string $resource = ActivityTypeResource::class;

    protected static ?string $pluginName = 'time-off';
}
