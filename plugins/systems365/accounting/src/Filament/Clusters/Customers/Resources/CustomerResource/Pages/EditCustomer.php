<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages;

use Systems365\Account\Filament\Resources\CustomerResource\Pages\EditCustomer as BaseEditCustomer;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource;

class EditCustomer extends BaseEditCustomer
{
    protected static string $resource = CustomerResource::class;
}
