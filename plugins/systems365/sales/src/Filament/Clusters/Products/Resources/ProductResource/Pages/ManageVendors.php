<?php

namespace Systems365\Sale\Filament\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ManageVendors as BaseManageVendors;
use Systems365\Sale\Filament\Clusters\Products\Resources\ProductResource;

class ManageVendors extends BaseManageVendors
{
    protected static string $resource = ProductResource::class;
}
