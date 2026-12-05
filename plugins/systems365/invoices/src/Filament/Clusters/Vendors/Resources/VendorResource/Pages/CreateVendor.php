<?php

namespace Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource\Pages;

use Systems365\Account\Filament\Resources\VendorResource\Pages\CreateVendor as BaseCreateVendor;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource;

class CreateVendor extends BaseCreateVendor
{
    protected static string $resource = VendorResource::class;
}
