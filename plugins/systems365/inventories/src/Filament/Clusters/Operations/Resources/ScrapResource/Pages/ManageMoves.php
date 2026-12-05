<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\ScrapResource\Pages;

use Systems365\Inventory\Filament\Clusters\Operations\Resources\OperationResource\Pages\ManageMoves as OperationManageMoves;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ScrapResource;

class ManageMoves extends OperationManageMoves
{
    protected static string $resource = ScrapResource::class;
}
