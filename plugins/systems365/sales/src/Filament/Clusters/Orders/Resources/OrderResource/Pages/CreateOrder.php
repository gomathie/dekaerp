<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\OrderResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\CreateQuotation as BaseCreateOrders;

class CreateOrder extends BaseCreateOrders
{
    protected static string $resource = OrderResource::class;

    protected function getRedirectUrl(): string
    {
        return QuotationResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
