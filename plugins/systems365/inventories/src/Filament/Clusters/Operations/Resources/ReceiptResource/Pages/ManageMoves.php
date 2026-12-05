<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Pages;

use Systems365\Inventory\Filament\Clusters\Operations\Resources\OperationResource\Pages\ManageMoves as OperationManageMoves;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource;

class ManageMoves extends OperationManageMoves
{
    protected static string $resource = ReceiptResource::class;
}
