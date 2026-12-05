<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages\ViewJobPosition as BaseViewJobPosition;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\JobPositionResource;

class ViewJobPosition extends BaseViewJobPosition
{
    protected static string $resource = JobPositionResource::class;
}
