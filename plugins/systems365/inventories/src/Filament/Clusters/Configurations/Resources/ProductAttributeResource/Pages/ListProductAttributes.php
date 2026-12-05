<?php

namespace Systems365\Inventory\Filament\Clusters\Configurations\Resources\ProductAttributeResource\Pages;

use Systems365\Inventory\Filament\Clusters\Configurations\Resources\ProductAttributeResource;
use Systems365\Product\Filament\Resources\AttributeResource\Pages\ListAttributes;

class ListProductAttributes extends ListAttributes
{
    protected static string $resource = ProductAttributeResource::class;
}
