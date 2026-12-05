<?php

namespace Systems365\Account\Filament\Resources\CustomerResource\Pages;

use Systems365\Account\Filament\Resources\CustomerResource;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\ManageAddresses as BaseManageAddresses;

class ManageAddresses extends BaseManageAddresses
{
    protected static string $resource = CustomerResource::class;
}
