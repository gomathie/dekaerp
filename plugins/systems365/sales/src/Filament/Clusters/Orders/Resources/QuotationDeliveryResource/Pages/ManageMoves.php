<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource\Pages;

use Systems365\Inventory\Filament\Clusters\Operations\Resources\DeliveryResource\Pages\ManageMoves as BaseManageMoves;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationDeliveryResource;

class ManageMoves extends BaseManageMoves
{
    protected static string $resource = QuotationDeliveryResource::class;
}
