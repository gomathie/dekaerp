<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewVehicle extends ViewRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = VehicleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
