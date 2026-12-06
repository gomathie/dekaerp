<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageMoves as BaseManageMoves;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource;

class ManageMoves extends BaseManageMoves
{
    protected static string $resource = ProductResource::class;
}
