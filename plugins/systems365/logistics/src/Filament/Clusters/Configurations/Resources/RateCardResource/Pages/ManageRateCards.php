<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateCardResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateCardResource;

class ManageRateCards extends ManageRecords
{
    protected static string $resource = RateCardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus-circle')
                ->slideOver(),
        ];
    }
}
