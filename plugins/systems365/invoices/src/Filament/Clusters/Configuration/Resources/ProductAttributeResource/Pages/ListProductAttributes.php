<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductAttributeResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductAttributeResource;
use Systems365\Product\Filament\Resources\AttributeResource\Pages\ListAttributes;

class ListProductAttributes extends ListAttributes
{
    protected static string $resource = ProductAttributeResource::class;
}
