<?php

namespace Systems365\Invoice\Filament\Clusters\Vendors\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource\Pages\ListProducts as BaseListProducts;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ProductResource;

class ListProducts extends BaseListProducts
{
    protected static string $resource = ProductResource::class;
}
