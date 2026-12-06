<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductAttributeResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductAttributeResource\Pages\ListProductAttributes as BaseListProductAttributes;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductAttributeResource;

class ListProductAttributes extends BaseListProductAttributes
{
    protected static string $resource = ProductAttributeResource::class;
}
