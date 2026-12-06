<?php

namespace Systems365\Sale\Filament\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ProductResource\Pages\CreateProduct as BaseCreateProduct;
use Systems365\Sale\Filament\Clusters\Products\Resources\ProductResource;

class CreateProduct extends BaseCreateProduct
{
    protected static string $resource = ProductResource::class;
}
