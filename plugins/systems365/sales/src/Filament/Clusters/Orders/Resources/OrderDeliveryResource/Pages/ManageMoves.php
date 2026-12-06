<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\OrderDeliveryResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderDeliveryResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource\Pages\ManageMoves as BaseManageMoves;

class ManageMoves extends BaseManageMoves
{
    protected static string $resource = OrderDeliveryResource::class;
}
