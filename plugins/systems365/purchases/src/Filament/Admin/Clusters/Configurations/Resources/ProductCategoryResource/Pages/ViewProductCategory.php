<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductCategoryResource\Pages;

use Systems365\Product\Filament\Resources\CategoryResource\Pages\ViewCategory;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductCategoryResource;

class ViewProductCategory extends ViewCategory
{
    protected static string $resource = ProductCategoryResource::class;
}
