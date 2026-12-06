<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\DeliveryResource\Schemas;

use Filament\Schemas\Schema;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\OperationResource;

class DeliveryForm
{
    public static function configure(Schema $schema): Schema
    {
        return OperationResource::form($schema);
    }
}
