<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Product\Filament\Resources\ProductResource\Pages\EditProduct as BaseEditProduct;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource;

class EditProduct extends BaseEditProduct
{
    protected static string $resource = ProductResource::class;
}
