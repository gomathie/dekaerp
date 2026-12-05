<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityPlanResource\Pages;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\ActivityPlanResource\Pages\ListActivityPlans as BaseListActivityPlans;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityPlanResource;

class ListActivityPlans extends BaseListActivityPlans
{
    protected static string $resource = ActivityPlanResource::class;

    protected static ?string $pluginName = 'recruitments';
}
