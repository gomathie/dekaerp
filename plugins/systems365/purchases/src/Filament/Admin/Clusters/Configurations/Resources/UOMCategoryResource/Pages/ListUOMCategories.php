<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\UOMCategoryResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\UOMCategoryResource;
use Systems365\Support\Filament\Resources\UOMCategoryResource\Pages\ListUOMCategories as BaseListUOMCategories;

class ListUOMCategories extends BaseListUOMCategories
{
    protected static string $resource = UOMCategoryResource::class;
}
