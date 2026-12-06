<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\BankAccountResource\Pages;

use Systems365\Account\Filament\Resources\BankAccountResource\Pages\ListBankAccounts as BaseManageBankAccounts;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\BankAccountResource;

class ListBankAccounts extends BaseManageBankAccounts
{
    protected static string $resource = BankAccountResource::class;
}
