<?php

namespace Systems365\Account\Filament\Resources\ProductCategoryResource\Pages;

use Systems365\Account\Filament\Resources\ProductCategoryResource;
use Systems365\Product\Filament\Resources\CategoryResource\Pages\CreateCategory;

class CreateProductCategory extends CreateCategory
{
    protected static string $resource = ProductCategoryResource::class;
}
