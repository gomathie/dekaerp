<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource\Pages\EditProduct as BaseEditProduct;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\ProductResource;

class EditProduct extends BaseEditProduct
{
    protected static string $resource = ProductResource::class;
}
