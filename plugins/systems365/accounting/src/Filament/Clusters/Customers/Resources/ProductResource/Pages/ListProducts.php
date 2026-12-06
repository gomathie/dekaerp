<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource\Pages\ListProducts as BaseListProducts;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\ProductResource;

class ListProducts extends BaseListProducts
{
    protected static string $resource = ProductResource::class;
}
