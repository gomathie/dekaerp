<?php

namespace Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource;

class ManageBaggers extends ManageRecords
{
    protected static string $resource = BaggerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus-circle'),
        ];
    }
}
