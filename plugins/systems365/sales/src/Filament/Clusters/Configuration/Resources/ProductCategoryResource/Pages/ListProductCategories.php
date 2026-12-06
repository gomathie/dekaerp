<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages\ListProductCategories as BaseListProductCategories;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductCategoryResource;

class ListProductCategories extends BaseListProductCategories
{
    protected static string $resource = ProductCategoryResource::class;
}
