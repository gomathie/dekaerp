<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\ActivityTypeResource\Pages;

use Systems365\Sale\Filament\Clusters\Configuration\Resources\ActivityTypeResource;
use Systems365\Support\Filament\Resources\ActivityTypeResource\Pages\ListActivityTypes as BaseListActivityTypes;

class ListActivityTypes extends BaseListActivityTypes
{
    protected static string $resource = ActivityTypeResource::class;
}
