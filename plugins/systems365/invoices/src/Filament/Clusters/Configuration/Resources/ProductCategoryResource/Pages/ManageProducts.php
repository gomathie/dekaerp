<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductCategoryResource;
use Systems365\Product\Filament\Resources\CategoryResource\Pages\ManageProducts as BaseManageProducts;

class ManageProducts extends BaseManageProducts
{
    protected static string $resource = ProductCategoryResource::class;
}
