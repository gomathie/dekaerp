<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources;

use Filament\Resources\Pages\Page;
use Systems365\Account\Filament\Resources\CustomerResource as BaseCustomerResource;
use Systems365\Accounting\Filament\Clusters\Customers;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages\CreateCustomer;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages\EditCustomer;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ListCustomers;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ManageAddresses;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ManageBankAccounts;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ManageBills;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ManageContacts;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ManageInvoices;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ManagePurchases;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ViewCustomer;
use Systems365\Accounting\Models\Customer;
use Systems365\PluginManager\Package;

class CustomerResource extends BaseCustomerResource
{
    protected static ?string $model = Customer::class;

    protected static bool $shouldRegisterNavigation = true;

    protected static bool $isGloballySearchable = true;

    protected static ?int $navigationSort = 5;

    protected static ?string $cluster = Customers::class;

    public static function getRecordSubNavigation(Page $page): array
    {
        $items = [
            ViewCustomer::class,
            EditCustomer::class,
            ManageContacts::class,
            ManageAddresses::class,
            ManageBankAccounts::class,
        ];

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

    public static function getPages(): array
    {
        $pages = [
            'index'         => ListCustomers::route('/'),
            'create'        => CreateCustomer::route('/create'),
            'view'          => ViewCustomer::route('/{record}'),
            'edit'          => EditCustomer::route('/{record}/edit'),
            'contacts'      => ManageContacts::route('/{record}/contacts'),
            'addresses'     => ManageAddresses::route('/{record}/addresses'),
            'bank-accounts' => ManageBankAccounts::route('/{record}/bank-accounts'),
        ];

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
