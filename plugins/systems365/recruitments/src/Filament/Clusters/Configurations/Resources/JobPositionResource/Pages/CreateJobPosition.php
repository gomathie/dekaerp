<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages\CreateJobPosition as BaseCreateJobPosition;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\JobPositionResource;

class CreateJobPosition extends BaseCreateJobPosition
{
    protected static string $resource = JobPositionResource::class;
}
