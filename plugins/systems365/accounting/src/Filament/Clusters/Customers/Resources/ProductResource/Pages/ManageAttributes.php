<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource\Pages\ManageAttributes as BaseManageAttributes;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\ProductResource;

class ManageAttributes extends BaseManageAttributes
{
    protected static string $resource = ProductResource::class;
}
