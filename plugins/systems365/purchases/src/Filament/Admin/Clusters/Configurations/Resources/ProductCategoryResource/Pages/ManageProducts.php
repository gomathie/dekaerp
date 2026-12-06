<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductCategoryResource\Pages;

use Systems365\Product\Filament\Resources\CategoryResource\Pages\ManageProducts as BaseManageProducts;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductCategoryResource;

class ManageProducts extends BaseManageProducts
{
    protected static string $resource = ProductCategoryResource::class;
}
