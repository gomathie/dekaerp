<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\OrderDeliveryResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderDeliveryResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource\Pages\EditDelivery as BaseEditDelivery;

class EditDelivery extends BaseEditDelivery
{
    protected static string $resource = OrderDeliveryResource::class;
}
