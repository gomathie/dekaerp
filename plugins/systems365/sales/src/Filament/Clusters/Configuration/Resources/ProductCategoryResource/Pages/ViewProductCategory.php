<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages\ViewProductCategory as BaseViewProductCategory;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductCategoryResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewProductCategory extends BaseViewProductCategory
{
    use HasRecordNavigationTabs;

    protected static string $resource = ProductCategoryResource::class;
}
