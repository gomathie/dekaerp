<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductAttributeResource\Pages;

use Systems365\Product\Filament\Resources\AttributeResource\Pages\ListAttributes;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductAttributeResource;

class ListProductAttributes extends ListAttributes
{
    protected static string $resource = ProductAttributeResource::class;
}
