<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductCategoryResource\Pages;

use Systems365\Product\Filament\Resources\CategoryResource\Pages\ListCategories;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductCategoryResource;

class ListProductCategories extends ListCategories
{
    protected static string $resource = ProductCategoryResource::class;
}
