<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateZoneResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateZoneResource;

class ManageRateZones extends ManageRecords
{
    protected static string $resource = RateZoneResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus-circle'),
        ];
    }
}
