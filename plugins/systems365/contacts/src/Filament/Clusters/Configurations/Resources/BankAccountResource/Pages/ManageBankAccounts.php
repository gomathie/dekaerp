<?php

namespace Systems365\Contact\Filament\Clusters\Configurations\Resources\BankAccountResource\Pages;

use Systems365\Contact\Filament\Clusters\Configurations\Resources\BankAccountResource;
use Systems365\Partner\Filament\Resources\BankAccountResource\Pages\ManageBankAccounts as BaseManageBankAccounts;

class ManageBankAccounts extends BaseManageBankAccounts
{
    protected static string $resource = BankAccountResource::class;
}
