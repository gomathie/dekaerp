<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Product\Filament\Resources\ProductResource\Pages\ListProducts as BaseListProducts;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource;

class ListProducts extends BaseListProducts
{
    protected static string $resource = ProductResource::class;
}
