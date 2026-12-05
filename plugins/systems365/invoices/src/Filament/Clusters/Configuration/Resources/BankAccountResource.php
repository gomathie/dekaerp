<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources;

use Systems365\Account\Filament\Resources\BankAccountResource as BaseBankAccountResource;
use Systems365\Invoice\Filament\Clusters\Configuration;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\BankAccountResource\Pages\ListBankAccounts;
use Systems365\Invoice\Models\BankAccount;

class BankAccountResource extends BaseBankAccountResource
{
    protected static ?string $model = BankAccount::class;

    protected static bool $shouldRegisterNavigation = true;

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = Configuration::class;

    public static function getPages(): array
    {
        return [
            'index'  => ListBankAccounts::route('/'),
        ];
    }
}
