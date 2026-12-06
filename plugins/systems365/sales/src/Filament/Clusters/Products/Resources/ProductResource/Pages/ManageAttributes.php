<?php

namespace Systems365\Sale\Filament\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ProductResource\Pages\ManageAttributes as BaseManageAttributes;
use Systems365\Sale\Filament\Clusters\Products\Resources\ProductResource;

class ManageAttributes extends BaseManageAttributes
{
    protected static string $resource = ProductResource::class;
}
