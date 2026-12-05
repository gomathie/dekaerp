<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\UOMCategoryResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\UOMCategoryResource;
use Systems365\Support\Filament\Resources\UOMCategoryResource\Pages\CreateUOMCategory as BaseCreateUOMCategory;

class CreateUOMCategory extends BaseCreateUOMCategory
{
    protected static string $resource = UOMCategoryResource::class;
}
