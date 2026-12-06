<?php

namespace Systems365\Account\Filament\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource;
use Systems365\Product\Filament\Resources\ProductResource\Pages\ManageAttributes as BaseManageAttributes;

class ManageAttributes extends BaseManageAttributes
{
    protected static string $resource = ProductResource::class;
}
