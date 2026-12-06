<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource\Pages;

use Systems365\Account\Filament\Resources\CustomerResource\Pages\ManageAddresses as BaseManageAddresses;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource;

class ManageAddresses extends BaseManageAddresses
{
    protected static string $resource = CustomerResource::class;
}
