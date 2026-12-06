<?php

namespace Systems365\Product\Filament\Resources\ProductResource\Support;

use Systems365\Support\Filament\Contributions\AbstractSchemaRegistry;

class ProductSchemaRegistry extends AbstractSchemaRegistry
{
    protected static function scope(): string
    {
        return 'product';
    }
}
