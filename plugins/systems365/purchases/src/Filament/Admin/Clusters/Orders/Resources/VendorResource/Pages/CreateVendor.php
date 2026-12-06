<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages;

use Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource\Pages\CreateVendor as BaseCreateVendor;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource;

class CreateVendor extends BaseCreateVendor
{
    protected static string $resource = VendorResource::class;
}
