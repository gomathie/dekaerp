<?php

namespace Systems365\Account\Filament\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource;
use Systems365\Product\Filament\Resources\ProductResource\Pages\ListProducts as BaseListProducts;

class ListProducts extends BaseListProducts
{
    protected static string $resource = ProductResource::class;
}
