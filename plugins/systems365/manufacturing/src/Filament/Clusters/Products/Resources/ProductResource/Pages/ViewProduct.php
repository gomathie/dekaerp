<?php

namespace Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ViewProduct as BaseViewProduct;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource;

class ViewProduct extends BaseViewProduct
{
    protected static string $resource = ProductResource::class;
}
