<?php

namespace Systems365\Account\Filament\Resources\VendorResource\Pages;

use Systems365\Account\Filament\Resources\PartnerResource\Pages\ManageAddresses as BaseManageAddresses;
use Systems365\Account\Filament\Resources\VendorResource;

class ManageAddresses extends BaseManageAddresses
{
    protected static string $resource = VendorResource::class;
}
