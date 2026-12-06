<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource\Pages\EditProduct as BaseEditProduct;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\ProductResource;

class EditProduct extends BaseEditProduct
{
    protected static string $resource = ProductResource::class;
}
