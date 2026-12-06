<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource\Pages;

use Systems365\Account\Filament\Resources\CustomerResource\Pages\ManageContacts as BaseManageContacts;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource;

class ManageContacts extends BaseManageContacts
{
    protected static string $resource = CustomerResource::class;
}
