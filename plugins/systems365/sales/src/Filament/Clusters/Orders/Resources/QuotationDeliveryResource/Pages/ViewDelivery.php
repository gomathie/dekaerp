<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource\Pages;

use Systems365\Inventory\Filament\Clusters\Operations\Resources\DeliveryResource\Pages\ViewDelivery as BaseViewDelivery;
use Systems365\Sale\Filament\Clusters\Orders\Resources\Concerns\ReplacesNextTransferAction;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource;

class ViewDelivery extends BaseViewDelivery
{
    use ReplacesNextTransferAction;

    protected static string $resource = QuotationDeliveryResource::class;
}
