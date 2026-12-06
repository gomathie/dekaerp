<?php

namespace Systems365\Account\Filament\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource;
use Systems365\Product\Filament\Resources\ProductResource\Pages\ManageVariants as BaseManageVariants;

class ManageVariants extends BaseManageVariants
{
    protected static string $resource = ProductResource::class;
}
