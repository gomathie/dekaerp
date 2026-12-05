<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\OrderDeliveryResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderDeliveryResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource\Pages\ViewDelivery as BaseViewDelivery;

class ViewDelivery extends BaseViewDelivery
{
    protected static string $resource = OrderDeliveryResource::class;
}
