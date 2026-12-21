<?php

namespace Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\GateDriverResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\GateDriverResource;

class ManageGateDrivers extends ManageRecords
{
    protected static string $resource = GateDriverResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->icon('heroicon-o-plus-circle'),
        ];
    }
}
