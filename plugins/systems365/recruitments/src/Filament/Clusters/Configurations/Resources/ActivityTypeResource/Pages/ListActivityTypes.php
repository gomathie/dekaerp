<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityTypeResource\Pages;

use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityTypeResource;
use Systems365\Support\Filament\Resources\ActivityTypeResource\Pages\ListActivityTypes as BaseListActivityTypes;

class ListActivityTypes extends BaseListActivityTypes
{
    protected static string $resource = ActivityTypeResource::class;

    protected static ?string $pluginName = 'recruitments';
}
