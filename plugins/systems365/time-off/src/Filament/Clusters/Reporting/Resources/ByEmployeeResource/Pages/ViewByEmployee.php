<?php

namespace Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource\Pages;

use Systems365\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource\Pages\ViewTimeOff as BaseViewTimeOff;
use Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource;

class ViewByEmployee extends BaseViewTimeOff
{
    protected static string $resource = ByEmployeeResource::class;
}
