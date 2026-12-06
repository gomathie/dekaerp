<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\ProductResource\Pages;

use Systems365\Accounting\Filament\Clusters\Customers\Resources\ProductResource;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageBillsOfMaterials as BaseManageBillsOfMaterials;

class ManageBillsOfMaterials extends BaseManageBillsOfMaterials
{
    protected static string $resource = ProductResource::class;
}
