<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource\Pages;

use Systems365\Inventory\Filament\Clusters\Operations\Resources\DeliveryResource\Pages\EditDelivery as BaseEditDelivery;
use Systems365\Sale\Filament\Clusters\Orders\Resources\Concerns\ReplacesNextTransferAction;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource;

class EditDelivery extends BaseEditDelivery
{
    use ReplacesNextTransferAction;

    protected static string $resource = QuotationDeliveryResource::class;
}
