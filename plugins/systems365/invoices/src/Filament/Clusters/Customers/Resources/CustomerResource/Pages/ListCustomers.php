<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource\Pages;

use Systems365\Account\Filament\Resources\CustomerResource\Pages\ListCustomers as BaseListCustomers;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource;

class ListCustomers extends BaseListCustomers
{
    protected static string $resource = CustomerResource::class;
}
