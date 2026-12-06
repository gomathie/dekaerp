<?php

namespace Systems365\Account\Filament\Resources;

use Filament\Resources\Pages\Page;
use Filament\Tables\Table;
use Systems365\Account\Filament\Resources\CustomerResource\Pages\CreateCustomer;
use Systems365\Account\Filament\Resources\CustomerResource\Pages\EditCustomer;
use Systems365\Account\Filament\Resources\CustomerResource\Pages\ListCustomers;
use Systems365\Account\Filament\Resources\CustomerResource\Pages\ManageAddresses;
use Systems365\Account\Filament\Resources\CustomerResource\Pages\ManageBankAccounts;
use Systems365\Account\Filament\Resources\CustomerResource\Pages\ManageContacts;
use Systems365\Account\Filament\Resources\CustomerResource\Pages\ViewCustomer;
use Systems365\Account\Filament\Resources\CustomerResource\Tables\CustomersTable;
use Systems365\Account\Models\Customer;

class CustomerResource extends PartnerResource
{
    protected static ?string $model = Customer::class;

    public static function table(Table $table): Table
    {
        return CustomersTable::configure($table);
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewCustomer::class,
            EditCustomer::class,
            ManageContacts::class,
            ManageAddresses::class,
            ManageBankAccounts::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index'         => ListCustomers::route('/'),
            'create'        => CreateCustomer::route('/create'),
            'edit'          => EditCustomer::route('/{record}/edit'),
            'view'          => ViewCustomer::route('/{record}'),
            'contacts'      => ManageContacts::route('/{record}/contacts'),
            'addresses'     => ManageAddresses::route('/{record}/addresses'),
            'bank-accounts' => ManageBankAccounts::route('/{record}/bank-accounts'),
        ];
    }
}
