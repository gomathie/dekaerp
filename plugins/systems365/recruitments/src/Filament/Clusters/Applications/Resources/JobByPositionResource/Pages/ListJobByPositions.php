<?php

namespace Systems365\Recruitment\Filament\Clusters\Applications\Resources\JobByPositionResource\Pages;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages\ListJobPositions as JobPositionResource;
use Systems365\Recruitment\Filament\Clusters\Applications\Resources\JobByPositionResource;

class ListJobByPositions extends JobPositionResource
{
    protected static string $resource = JobByPositionResource::class;

    public function getHeaderActions(): array
    {
        return [];
    }
}
