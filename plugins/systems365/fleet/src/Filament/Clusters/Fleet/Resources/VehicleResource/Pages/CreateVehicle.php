<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource;
use Systems365\Fleet\Support\FleetAccess;

class CreateVehicle extends CreateRecord
{
    protected static string $resource = VehicleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        FleetAccess::ensureEnabled((int) ($data['company_id'] ?? 0));

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
