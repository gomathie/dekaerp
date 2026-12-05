<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource\Pages;

use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ManageBankAccounts as BaseManageBankAccounts;
use Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ManageBankAccounts extends BaseManageBankAccounts
{
    use HasRecordNavigationTabs;

    protected static string $resource = CustomerResource::class;
}
