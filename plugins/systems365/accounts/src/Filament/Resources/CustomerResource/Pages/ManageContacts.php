<?php

namespace Systems365\Account\Filament\Resources\CustomerResource\Pages;

use Systems365\Account\Filament\Resources\CustomerResource;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\ManageContacts as BaseManageContacts;

class ManageContacts extends BaseManageContacts
{
    protected static string $resource = CustomerResource::class;
}
