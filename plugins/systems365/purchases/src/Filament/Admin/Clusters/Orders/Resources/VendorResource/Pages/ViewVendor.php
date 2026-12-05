<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages;

use Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource\Pages\ViewVendor as BaseViewVendor;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource;

class ViewVendor extends BaseViewVendor
{
    protected static string $resource = VendorResource::class;
}
