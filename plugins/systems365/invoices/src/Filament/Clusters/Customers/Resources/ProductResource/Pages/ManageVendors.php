<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages;

use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ManageVendors as BaseManageVendors;

class ManageVendors extends BaseManageVendors
{
    protected static string $resource = ProductResource::class;
}
