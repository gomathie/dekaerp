<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\ServiceEntryResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\ServiceEntryResource;
use Systems365\Fleet\Models\ServiceEntry;
use Systems365\Fleet\Services\VehicleLogService;

/**
 * Entries are written only by VehicleLogService (odometer check, and the
 * expense Logistics books from it), never by the action's default create.
 */
class ManageServiceEntries extends ManageRecords
{
    protected static string $resource = ServiceEntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus-circle')
                ->using(fn (array $data): ServiceEntry => app(VehicleLogService::class)->recordService($data)),
        ];
    }
}
