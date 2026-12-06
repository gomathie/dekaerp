<?php

namespace Systems365\Account\Filament\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource;
use Systems365\Product\Filament\Resources\ProductResource\Pages\ViewProduct as BaseViewProduct;

class ViewProduct extends BaseViewProduct
{
    protected static string $resource = ProductResource::class;
}
