<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages\ManageProducts as BaseManageProducts;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductCategoryResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ManageProducts extends BaseManageProducts
{
    use HasRecordNavigationTabs;

    protected static string $resource = ProductCategoryResource::class;
}
