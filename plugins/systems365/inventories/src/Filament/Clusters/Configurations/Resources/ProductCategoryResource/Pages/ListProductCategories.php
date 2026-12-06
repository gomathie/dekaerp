<?php

namespace Systems365\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Pages;

use Systems365\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource;
use Systems365\Product\Filament\Resources\CategoryResource\Pages\ListCategories;

class ListProductCategories extends ListCategories
{
    protected static string $resource = ProductCategoryResource::class;
}
