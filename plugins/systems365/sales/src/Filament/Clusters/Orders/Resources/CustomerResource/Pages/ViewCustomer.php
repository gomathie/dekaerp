<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource\Pages;

use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ViewCustomer as BaseViewCustomer;
use Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource;

class ViewCustomer extends BaseViewCustomer
{
    protected static string $resource = CustomerResource::class;
}
