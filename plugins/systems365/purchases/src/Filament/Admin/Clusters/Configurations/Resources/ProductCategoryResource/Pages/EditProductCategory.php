<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductCategoryResource\Pages;

use Systems365\Product\Filament\Resources\CategoryResource\Pages\EditCategory;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductCategoryResource;

class EditProductCategory extends EditCategory
{
    protected static string $resource = ProductCategoryResource::class;
}
