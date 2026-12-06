<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityPlanResource\Pages;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\ActivityPlanResource\Pages\EditActivityPlan as BaseEditActivityPlan;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityPlanResource;

class EditActivityPlan extends BaseEditActivityPlan
{
    protected static string $resource = ActivityPlanResource::class;
}
