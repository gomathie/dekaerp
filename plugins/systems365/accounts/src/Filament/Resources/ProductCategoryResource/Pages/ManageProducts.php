<?php

namespace Systems365\Account\Filament\Resources\ProductCategoryResource\Pages;

use Systems365\Account\Filament\Resources\ProductCategoryResource;
use Systems365\Product\Filament\Resources\CategoryResource\Pages\ManageProducts as BaseManageProducts;

class ManageProducts extends BaseManageProducts
{
    protected static string $resource = ProductCategoryResource::class;
}
