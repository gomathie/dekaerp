<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages;

use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource\Pages\EditJobPosition as BaseEditJobPosition;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\JobPositionResource;

class EditJobPosition extends BaseEditJobPosition
{
    protected static string $resource = JobPositionResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->prepareData($data);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->prepareData($data);
    }

    protected function afterSave(): void
    {
        $this->record->refresh();
    }

    public function prepareData($data): array
    {
        $model = $this->record;

        return array_merge($data, [
            'no_of_employee'       => $model->no_of_employee,
            'no_of_hired_employee' => $model->no_of_hired_employee,
            'expected_employees'   => $model->expected_employees,
        ]);
    }
}
