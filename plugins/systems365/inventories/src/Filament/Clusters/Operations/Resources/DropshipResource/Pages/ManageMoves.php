<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\DropshipResource\Pages;

use Systems365\Inventory\Filament\Clusters\Operations\Resources\DropshipResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\OperationResource\Pages\ManageMoves as OperationManageMoves;

class ManageMoves extends OperationManageMoves
{
    protected static string $resource = DropshipResource::class;
}
