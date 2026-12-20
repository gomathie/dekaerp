<?php

namespace Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PaymentResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PaymentResource;
use Systems365\PlatformBilling\Filament\Concerns\NamesTheCompanyShown;

class ListPayments extends ListRecords
{
    use NamesTheCompanyShown;

    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
