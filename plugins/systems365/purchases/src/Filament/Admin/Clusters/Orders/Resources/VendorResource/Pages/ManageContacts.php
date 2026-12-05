<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages;

use Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource\Pages\ManageContacts as BaseManageContacts;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource;

class ManageContacts extends BaseManageContacts
{
    protected static string $resource = VendorResource::class;
}
