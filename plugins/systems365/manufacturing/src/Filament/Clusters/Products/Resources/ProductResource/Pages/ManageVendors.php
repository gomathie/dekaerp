<?php

namespace Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ManageVendors as BaseManageVendors;

class ManageVendors extends BaseManageVendors
{
    protected static string $resource = ProductResource::class;
}
