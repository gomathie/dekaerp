<?php

namespace Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\CreditCustomerResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\CreditCustomerResource;

class ManageCreditCustomers extends ManageRecords
{
    protected static string $resource = CreditCustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->icon('heroicon-o-plus-circle'),
        ];
    }
}
