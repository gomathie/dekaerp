<?php

namespace Systems365\Account\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Account\Filament\Resources\BankAccountResource\Pages\ListBankAccounts;
use Systems365\Account\Filament\Resources\BankAccountResource\Schemas\BankAccountForm;
use Systems365\Account\Filament\Resources\BankAccountResource\Tables\BankAccountsTable;
use Systems365\Partner\Filament\Resources\BankAccountResource as BaseBankAccountResource;

class BankAccountResource extends BaseBankAccountResource
{
    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return BankAccountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BankAccountsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBankAccounts::route('/'),
        ];
    }
}
