<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources\ServiceTypeResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\ServiceTypeResource;

class ManageServiceTypes extends ManageRecords
{
    protected static string $resource = ServiceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus-circle'),
        ];
    }
}
