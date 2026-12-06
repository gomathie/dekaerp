<?php

namespace Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource\Pages;

use Systems365\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource\Pages\CreateTimeOff as BaseCreateTimeOff;
use Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource;

class CreateByEmployee extends BaseCreateTimeOff
{
    protected static string $resource = ByEmployeeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = parent::mutateFormDataBeforeCreate($data);

        $data['date_from'] = $data['request_date_from'] ?? null;
        $data['date_to'] = $data['request_date_to'] ?? null;

        return $data;
    }
}
