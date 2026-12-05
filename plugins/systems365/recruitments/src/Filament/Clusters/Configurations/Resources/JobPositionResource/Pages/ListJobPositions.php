<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages\ListJobPositions as BaseListJobPositions;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\JobPositionResource;

class ListJobPositions extends BaseListJobPositions
{
    protected static string $resource = JobPositionResource::class;
}
