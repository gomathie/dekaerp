<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityPlanResource\Pages;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\ActivityPlanResource\Pages\ViewActivityPlan as BaseViewActivityPlan;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityPlanResource;

class ViewActivityPlan extends BaseViewActivityPlan
{
    protected static string $resource = ActivityPlanResource::class;
}
