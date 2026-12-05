<?php

namespace Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource\Pages;

use Systems365\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource\Pages\ListTimeOff;
use Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource;

class ListByEmployees extends ListTimeOff
{
    protected static string $resource = ByEmployeeResource::class;
}
