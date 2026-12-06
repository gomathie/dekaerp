<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages;

use Systems365\Account\Filament\Resources\VendorResource\Pages\ManageBankAccounts as BaseManageBankAccounts;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource;

class ManageBankAccounts extends BaseManageBankAccounts
{
    protected static string $resource = VendorResource::class;
}
