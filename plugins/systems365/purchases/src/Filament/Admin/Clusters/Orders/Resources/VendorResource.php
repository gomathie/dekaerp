<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources;

use Filament\Resources\Pages\Page;
use Filament\Resources\RelationManagers\RelationGroup;
use Systems365\Field\Filament\Traits\HasCustomFields;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource as BaseVendorResource;
use Systems365\Partner\Filament\Resources\PartnerResource\RelationManagers\AddressesRelationManager;
use Systems365\Partner\Filament\Resources\PartnerResource\RelationManagers\ContactsRelationManager;
use Systems365\Purchase\Filament\Admin\Clusters\Orders;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\CreateVendor;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\EditVendor;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\ListVendors;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\ManageAddresses;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\ManageBankAccounts;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\ManageBills;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\ManageContacts;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\ManagePurchases;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\ViewVendor;
use Systems365\Purchase\Models\Partner;

class VendorResource extends BaseVendorResource
{
    use HasCustomFields;

    protected static ?string $model = Partner::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static bool $shouldRegisterNavigation = true;

    protected static bool $isGloballySearchable = true;

    protected static ?string $cluster = Orders::class;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('purchases::filament/admin/clusters/orders/resources/vendor.navigation.title');
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewVendor::class,
            EditVendor::class,
            ManageContacts::class,
            ManageAddresses::class,
            ManageBankAccounts::class,
            ManagePurchases::class,
            ManageBills::class,
        ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationGroup::make('Contacts', [
                ContactsRelationManager::class,
            ])
                ->icon('heroicon-o-users'),

            RelationGroup::make('Addresses', [
                AddressesRelationManager::class,
            ])
                ->icon('heroicon-o-map-pin'),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'         => ListVendors::route('/'),
            'create'        => CreateVendor::route('/create'),
            'view'          => ViewVendor::route('/{record}'),
            'edit'          => EditVendor::route('/{record}/edit'),
            'contacts'      => ManageContacts::route('/{record}/contacts'),
            'addresses'     => ManageAddresses::route('/{record}/addresses'),
            'bank-accounts' => ManageBankAccounts::route('/{record}/bank-accounts'),
            'bills'         => ManageBills::route('/{record}/bills'),
            'purchases'     => ManagePurchases::route('/{record}/purchases'),
        ];
    }
}
