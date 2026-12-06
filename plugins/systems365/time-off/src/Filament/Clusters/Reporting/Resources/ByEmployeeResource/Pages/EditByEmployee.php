<?php

namespace Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource\Pages;

use Systems365\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource\Pages\EditTimeOff as BaseEditTimeOff;
use Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource;

class EditByEmployee extends BaseEditTimeOff
{
    protected static string $resource = ByEmployeeResource::class;
}
