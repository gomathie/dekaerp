<?php

namespace Systems365\Sale\Filament\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ProductResource\Pages\ListProducts as BaseListProducts;
use Systems365\Sale\Filament\Clusters\Products\Resources\ProductResource;

class ListProducts extends BaseListProducts
{
    protected static string $resource = ProductResource::class;
}
