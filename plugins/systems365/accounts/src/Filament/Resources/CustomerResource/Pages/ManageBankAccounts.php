<?php

namespace Systems365\Account\Filament\Resources\CustomerResource\Pages;

use Systems365\Account\Filament\Resources\CustomerResource;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\ManageBankAccounts as BaseManageBankAccounts;

class ManageBankAccounts extends BaseManageBankAccounts
{
    protected static string $resource = CustomerResource::class;
}
