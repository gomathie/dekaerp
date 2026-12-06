<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource\Pages\ManageVariants as BaseManageVariants;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource;

class ManageVariants extends BaseManageVariants
{
    protected static string $resource = ProductResource::class;
}
