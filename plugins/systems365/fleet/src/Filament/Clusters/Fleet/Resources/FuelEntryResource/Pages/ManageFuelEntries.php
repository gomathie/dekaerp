<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\FuelEntryResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\FuelEntryResource;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Services\VehicleLogService;

/**
 * Entries are written only by VehicleLogService (odometer check, and the
 * expense Logistics books from it), never by the action's default create.
 */
class ManageFuelEntries extends ManageRecords
{
    protected static string $resource = FuelEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus-circle')
                ->using(fn (array $data): FuelEntry => app(VehicleLogService::class)->recordFuel($data)),
        ];
    }
}
