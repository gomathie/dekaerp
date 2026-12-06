<?php

namespace Systems365\Account\Filament\Resources\BankAccountResource\Pages;

use Systems365\Account\Filament\Resources\BankAccountResource;
use Systems365\Partner\Filament\Resources\BankAccountResource\Pages\ManageBankAccounts as BaseManageBankAccounts;

class ListBankAccounts extends BaseManageBankAccounts
{
    protected static string $resource = BankAccountResource::class;
}
