<?php

namespace Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageVariants as BaseManageVariants;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource;

class ManageVariants extends BaseManageVariants
{
    protected static string $resource = ProductResource::class;
}
