<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages\EditProductCategory as BaseEditProductCategory;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductCategoryResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class EditProductCategory extends BaseEditProductCategory
{
    use HasRecordNavigationTabs;

    protected static string $resource = ProductCategoryResource::class;
}
