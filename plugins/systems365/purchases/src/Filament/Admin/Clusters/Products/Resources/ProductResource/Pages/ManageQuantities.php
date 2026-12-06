<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageQuantities as BaseManageQuantities;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource;

class ManageQuantities extends BaseManageQuantities
{
    protected static string $resource = ProductResource::class;
}
