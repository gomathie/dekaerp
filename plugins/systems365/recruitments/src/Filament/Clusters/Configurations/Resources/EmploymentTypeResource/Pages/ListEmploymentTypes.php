<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\EmploymentTypeResource\Pages;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\EmploymentTypeResource\Pages\ListEmploymentTypes as BaseListEmploymentTypes;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\EmploymentTypeResource;

class ListEmploymentTypes extends BaseListEmploymentTypes
{
    protected static string $resource = EmploymentTypeResource::class;
}
