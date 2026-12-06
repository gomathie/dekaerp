<?php

namespace Systems365\Account\Filament\Resources;

use Filament\Resources\Pages\Page;
use Filament\Tables\Table;
use Systems365\Account\Filament\Resources\VendorResource\Pages\CreateVendor;
use Systems365\Account\Filament\Resources\VendorResource\Pages\EditVendor;
use Systems365\Account\Filament\Resources\VendorResource\Pages\ListVendors;
use Systems365\Account\Filament\Resources\VendorResource\Pages\ManageAddresses;
use Systems365\Account\Filament\Resources\VendorResource\Pages\ManageBankAccounts;
use Systems365\Account\Filament\Resources\VendorResource\Pages\ManageContacts;
use Systems365\Account\Filament\Resources\VendorResource\Pages\ViewVendor;
use Systems365\Account\Filament\Resources\VendorResource\Tables\VendorsTable;
use Systems365\Account\Models\Vendor;

class VendorResource extends PartnerResource
{
    protected static ?string $model = Vendor::class;

    public static function table(Table $table): Table
    {
        return VendorsTable::configure($table);
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewVendor::class,
            EditVendor::class,
            ManageContacts::class,
            ManageAddresses::class,
            ManageBankAccounts::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index'         => ListVendors::route('/'),
            'create'        => CreateVendor::route('/create'),
            'edit'          => EditVendor::route('/{record}/edit'),
            'view'          => ViewVendor::route('/{record}'),
            'contacts'      => ManageContacts::route('/{record}/contacts'),
            'addresses'     => ManageAddresses::route('/{record}/addresses'),
            'bank-accounts' => ManageBankAccounts::route('/{record}/bank-accounts'),
        ];
    }
}
