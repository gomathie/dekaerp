<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages;

use Systems365\Accounting\Filament\Clusters\Configuration\Resources\ProductCategoryResource;
use Systems365\Product\Filament\Resources\CategoryResource\Pages\ListCategories;

class ListProductCategories extends ListCategories
{
    protected static string $resource = ProductCategoryResource::class;
}
