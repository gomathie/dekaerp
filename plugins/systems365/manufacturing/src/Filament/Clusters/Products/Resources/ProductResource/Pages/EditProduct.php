<?php

namespace Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\EditProduct as BaseEditProduct;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource;

class EditProduct extends BaseEditProduct
{
    protected static string $resource = ProductResource::class;
}
