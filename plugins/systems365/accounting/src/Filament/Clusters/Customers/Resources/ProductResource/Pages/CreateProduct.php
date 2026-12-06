<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource\Pages\CreateProduct as BaseCreateProduct;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\ProductResource;

class CreateProduct extends BaseCreateProduct
{
    protected static string $resource = ProductResource::class;
}
