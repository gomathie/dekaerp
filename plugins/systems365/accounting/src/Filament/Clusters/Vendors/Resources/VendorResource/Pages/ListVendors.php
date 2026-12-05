<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages;

use Systems365\Account\Filament\Resources\VendorResource\Pages\ListVendors as BaseListVendors;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource;

class ListVendors extends BaseListVendors
{
    protected static string $resource = VendorResource::class;
}
