<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages;

use Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource\Pages\ManageAddresses as BaseManageAddresses;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource;

class ManageAddresses extends BaseManageAddresses
{
    protected static string $resource = VendorResource::class;
}
