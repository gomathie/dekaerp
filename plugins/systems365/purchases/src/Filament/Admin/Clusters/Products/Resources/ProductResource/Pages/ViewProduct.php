<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Product\Filament\Resources\ProductResource\Pages\ViewProduct as BaseViewProduct;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource;

class ViewProduct extends BaseViewProduct
{
    protected static string $resource = ProductResource::class;
}
