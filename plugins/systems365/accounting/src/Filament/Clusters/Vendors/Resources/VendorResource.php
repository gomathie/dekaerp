<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources;

use Filament\Resources\Pages\Page;
use Filament\Resources\RelationManagers\RelationGroup;
use Systems365\Account\Filament\Resources\VendorResource as BaseVendorResource;
use Systems365\Accounting\Filament\Clusters\Vendors;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages\CreateVendor;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages\EditVendor;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages\ListVendors;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages\ManageAddresses;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages\ManageBankAccounts;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages\ManageBills;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages\ManageContacts;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages\ManagePurchases;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\Pages\ViewVendor;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\VendorResource\RelationManagers\BankAccountsRelationManager;
use Systems365\Accounting\Models\Vendor;
use Systems365\PluginManager\Package;

class VendorResource extends BaseVendorResource
{
    protected static ?string $model = Vendor::class;

    protected static ?string $slug = '';

    protected static bool $shouldRegisterNavigation = true;

    protected static bool $isGloballySearchable = true;

    protected static ?int $navigationSort = 4;

    protected static ?string $cluster = Vendors::class;

    public static function getRelations(): array
    {
        $table = parent::getRelations();

        return [
            ...$table,
            RelationGroup::make('Bank Accounts', [
                BankAccountsRelationManager::class,
            ])
                ->icon('heroicon-o-banknotes'),
        ];
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        $items = [
            ViewVendor::class,
            EditVendor::class,
            ManageContacts::class,
            ManageAddresses::class,
            ManageBankAccounts::class,
        ];

        // Purchases and bills on every contact screen (unified contacts, user
        // 2026-11-11). The pages check the company switch and the user's
        // Purchases permissions themselves.
        if (Package::isPluginInstalled('purchases')) {
            $items[] = ManagePurchases::class;
            $items[] = ManageBills::class;
        }

        return $page->generateNavigationItems($items);
    }

    public static function getPages(): array
    {
        $pages = [
            'index'        => ListVendors::route('/'),
            'create'       => CreateVendor::route('/create'),
            'edit'         => EditVendor::route('/{record}/edit'),
            'view'         => ViewVendor::route('/{record}'),
            'contacts'     => ManageContacts::route('/{record}/contacts'),
            'addresses'    => ManageAddresses::route('/{record}/addresses'),
            'bank-account' => ManageBankAccounts::route('/{record}/bank-accounts'),
        ];

        if (Package::isPluginInstalled('purchases')) {
            $pages['purchases'] = ManagePurchases::route('/{record}/purchases');
            $pages['bills'] = ManageBills::route('/{record}/bills');
        }

        return $pages;
    }
}
