<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Product\Filament\Resources\ProductResource\Pages\CreateProduct as BaseCreateProduct;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource;

class CreateProduct extends BaseCreateProduct
{
    protected static string $resource = ProductResource::class;
}
