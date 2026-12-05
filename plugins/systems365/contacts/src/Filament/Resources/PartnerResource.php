<?php

namespace Systems365\Contact\Filament\Resources;

use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\RelationManagers\RelationGroup;
use Systems365\Contact\Filament\Resources\PartnerResource\Pages\CreatePartner;
use Systems365\Contact\Filament\Resources\PartnerResource\Pages\EditPartner;
use Systems365\Contact\Filament\Resources\PartnerResource\Pages\ListPartners;
use Systems365\Contact\Filament\Resources\PartnerResource\Pages\ManageAddresses;
use Systems365\Contact\Filament\Resources\PartnerResource\Pages\ManageBankAccounts;
use Systems365\Contact\Filament\Resources\PartnerResource\Pages\ManageBills;
use Systems365\Contact\Filament\Resources\PartnerResource\Pages\ManageContacts;
use Systems365\Contact\Filament\Resources\PartnerResource\Pages\ManageInvoices;
use Systems365\Contact\Filament\Resources\PartnerResource\Pages\ManagePurchases;
use Systems365\Contact\Filament\Resources\PartnerResource\Pages\ViewPartner;
use Systems365\Contact\Models\Partner;
use Systems365\Partner\Filament\Resources\PartnerResource as BasePartnerResource;
use Systems365\Partner\Filament\Resources\PartnerResource\RelationManagers\AddressesRelationManager;
use Systems365\Partner\Filament\Resources\PartnerResource\RelationManagers\ContactsRelationManager;
use Systems365\PluginManager\Package;
use Systems365\Support\Enums\NavigationGroup;

class PartnerResource extends BasePartnerResource
{
    protected static ?string $model = Partner::class;

    protected static ?string $slug = 'contact/contacts';

    protected static bool $shouldRegisterNavigation = true;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public static function getNavigationLabel(): string
    {
        return __('contacts::filament/resources/partner.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Contact;
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        $items = [
            ViewPartner::class,
            EditPartner::class,
            ManageContacts::class,
            ManageAddresses::class,
        ];

        if (Package::isPluginInstalled('accounts')) {
            $items[] = ManageBankAccounts::class;
        }

        // Purchases and bills on every contact screen (unified contacts, user
        // 2026-11-11). The pages check the company switch and the user's
        // Purchases permissions themselves.
        // What the customer was invoiced (user, 2026-11-22). The page checks
        // the Invoices switch and the invoice permission itself.
        if (Package::isPluginInstalled('invoices')) {
            $items[] = ManageInvoices::class;
        }

        if (Package::isPluginInstalled('purchases')) {
            $items[] = ManagePurchases::class;
            $items[] = ManageBills::class;
        }

        return $page->generateNavigationItems($items);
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
        $pages = [
            'index'     => ListPartners::route('/'),
            'create'    => CreatePartner::route('/create'),
            'view'      => ViewPartner::route('/{record}'),
            'edit'      => EditPartner::route('/{record}/edit'),
            'contacts'  => ManageContacts::route('/{record}/contacts'),
            'addresses' => ManageAddresses::route('/{record}/addresses'),
        ];

        if (Package::isPluginInstalled('accounts')) {
            $pages['bank-accounts'] = ManageBankAccounts::route('/{record}/bank-accounts');
        }

        if (Package::isPluginInstalled('invoices')) {
            $pages['invoices'] = ManageInvoices::route('/{record}/invoices');
        }

        if (Package::isPluginInstalled('purchases')) {
            $pages['purchases'] = ManagePurchases::route('/{record}/purchases');
            $pages['bills'] = ManageBills::route('/{record}/bills');
        }

        return $pages;
    }
}
