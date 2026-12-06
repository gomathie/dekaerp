<?php

namespace Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource\Pages;

use Systems365\Account\Filament\Resources\VendorResource\Pages\EditVendor as BaseEditVendor;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource;

class EditVendor extends BaseEditVendor
{
    protected static string $resource = VendorResource::class;
}
