<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\OrderResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderDeliveryResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\ManageDeliveries as BaseManageDeliveries;

class ManageDeliveries extends BaseManageDeliveries
{
    protected static string $resource = OrderResource::class;

    protected static ?string $relatedResource = OrderDeliveryResource::class;
}
