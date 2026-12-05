<?php

namespace Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource\Pages;

use Systems365\Account\Filament\Resources\VendorResource\Pages\ViewVendor as BaseViewVendor;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource;

class ViewVendor extends BaseViewVendor
{
    protected static string $resource = VendorResource::class;
}
