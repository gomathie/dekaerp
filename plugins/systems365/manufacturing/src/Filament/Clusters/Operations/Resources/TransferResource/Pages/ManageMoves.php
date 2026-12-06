<?php

namespace Systems365\Manufacturing\Filament\Clusters\Operations\Resources\TransferResource\Pages;

use Systems365\Inventory\Filament\Clusters\Operations\Resources\OperationResource\Pages\ManageMoves as BaseManageMoves;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\TransferResource;

class ManageMoves extends BaseManageMoves
{
    protected static string $resource = TransferResource::class;
}
