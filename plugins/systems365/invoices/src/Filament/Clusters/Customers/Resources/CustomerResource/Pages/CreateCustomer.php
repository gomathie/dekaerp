<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource\Pages;

use Systems365\Account\Filament\Resources\CustomerResource\Pages\CreateCustomer as BaseCreateCustomer;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource;

class CreateCustomer extends BaseCreateCustomer
{
    protected static string $resource = CustomerResource::class;
}
