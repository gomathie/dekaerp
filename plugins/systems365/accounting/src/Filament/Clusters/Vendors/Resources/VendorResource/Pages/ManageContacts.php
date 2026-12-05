<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages;

use Systems365\Account\Filament\Resources\VendorResource\Pages\ManageContacts as BaseManageContacts;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource;

class ManageContacts extends BaseManageContacts
{
    protected static string $resource = VendorResource::class;
}
