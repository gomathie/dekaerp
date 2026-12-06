<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Invoice\Filament\Clusters\Configuration;
use Systems365\Invoice\Filament\Clusters\Customers;
use Systems365\Invoice\Filament\Clusters\Vendors;
use Systems365\PluginManager\Exceptions\PluginNotEntitledException;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Sale\Enums\AdvancedPayment;
use Systems365\Sale\Filament\Clusters\Orders;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\ListQuotations;
use Systems365\Sale\Models\Order;
use Systems365\Sale\Services\Invoicer;
use Systems365\Sale\Services\OrderWorkflow;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    PluginAccess::flush();
    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

function setSalesEntitlement(Company $company, bool $enabled): void
{
    $plugin = Plugin::query()->where('name', 'sales')->firstOrFail();

    if ($enabled) {
        DB::table('company_plugin')->insertOrIgnore([
            'company_id' => $company->getKey(),
            'plugin_id'  => $plugin->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    } else {
        DB::table('company_plugin')
            ->where('company_id', $company->getKey())
            ->where('plugin_id', $plugin->getKey())
            ->delete();
    }

    PluginAccess::flush();
}

/**
 * User, 2026-11-23 (hotfix v1.16.6): customer invoices stay in the Invoices
 * group, first, with or without Sales, so the sidebar "Invoices" link opens
 * the invoices.
 *
 * Inverted from "shows invoices under sales only while the company has
 * sales" (v1.16.1): with invoices moved under Sales, only Configuration was
 * left in the group, and the "Invoices" link opened Bank Accounts.
 */
it('keeps customer invoices first in the invoices menu, with or without sales', function (): void {
    $company = Company::factory()->create();
    setSalesEntitlement($company, true);
    FilamentHelper::actingAsCompanyUser([$company], []);
    CompanyHelper::setActive([$company->getKey()]);

    $invoicesMenu = fn (): array => [
        Customers::getNavigationGroup(),
        Customers::getNavigationLabel(),
        // The sidebar link opens the group's first entry (lowest sort).
        Customers::getNavigationSort() < Configuration::getNavigationSort()
            && Customers::getNavigationSort() < Vendors::getNavigationSort(),
    ];

    $expected = [NavigationGroup::Invoice, __('invoices::filament/clusters/customers.navigation.title'), true];

    expect($invoicesMenu())->toBe($expected)
        ->and(Orders::getNavigationSort())->toBeNull();

    setSalesEntitlement($company, false);

    expect($invoicesMenu())->toBe($expected);
});

/**
 * Bills and expenses are their own sidebar module, "Expenditure" (TRACE365,
 * user 2026-11-30): money spent is not purchasing. Supersedes "Bills under
 * Purchase while the company has Purchases" (v1.16.1).
 */
it('shows bills and expenses as Expenditure, apart from purchasing', function (): void {
    $company = Company::factory()->create();
    FilamentHelper::actingAsCompanyUser([$company], []);
    CompanyHelper::setActive([$company->getKey()]);

    expect(Vendors::getNavigationGroup())->toBe(NavigationGroup::Expenditure)
        ->and(NavigationGroup::Expenditure->section())->toBe('sales-purchases')
        ->and(NavigationGroup::Expenditure->getLabel())->toBe('Expenditure');
});

it('enforces the sales entitlement across UI API policies and services', function (): void {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    setSalesEntitlement($companyA, true);
    setSalesEntitlement($companyB, true);
    $user = FilamentHelper::actingAsCompanyUser([$companyA, $companyB], [
        'view_any_sale_quotation',
        'view_any_sale_order',
    ]);
    CompanyHelper::setActive([$companyA->getKey()]);
    $order = SaleHelper::order(['company_id' => $companyA->getKey(), 'user_id' => $user->getKey()]);
    $plugin = Plugin::query()->where('name', 'sales')->firstOrFail();

    expect($plugin->is_installed)->toBeTrue()
        ->and(PluginAccess::enabledFor('sales', $companyA->getKey()))->toBeTrue()
        ->and(Orders::canAccess())->toBeTrue();

    Livewire::test(ListQuotations::class)->assertOk();
    $this->getJson(route('admin.api.v1.sales.orders.index'))->assertOk();

    setSalesEntitlement($companyA, false);

    expect(Orders::canAccess())->toBeFalse()
        ->and(Order::withoutGlobalScopes()->whereKey($order)->exists())->toBeTrue()
        ->and(PluginAccess::enabledFor('sales', $companyB->getKey()))->toBeTrue();

    Livewire::test(ListQuotations::class)->assertForbidden();
    $this->getJson(route('admin.api.v1.sales.orders.index'))->assertForbidden();

    CompanyHelper::setActive([$companyB->getKey()]);

    expect(Orders::canAccess())->toBeTrue();
    $this->getJson(route('admin.api.v1.sales.orders.index'))->assertOk();

    CompanyHelper::setActive([$companyA->getKey()]);

    expect(fn () => app(OrderWorkflow::class)->toggleLock($order->refresh()))
        ->toThrow(PluginNotEntitledException::class);

    setSalesEntitlement($companyA, true);

    expect(Orders::canAccess())->toBeTrue();
    Livewire::test(ListQuotations::class)->assertOk();
    $this->getJson(route('admin.api.v1.sales.orders.index'))->assertOk();
});

/**
 * SAAS-05 review finding 3: invoicing was guarded only by the screens. A job,
 * another plugin or a super-admin-bypassed policy could still invoice an order
 * of a company with Sales revoked. User decision, 2026-11-05: refuse.
 */
it('refuses to invoice an order once Sales is revoked for its company', function (): void {
    $company = Company::factory()->create();
    setSalesEntitlement($company, true);
    FilamentHelper::actingAsCompanyUser([$company], []);
    CompanyHelper::setActive([$company->getKey()]);
    $order = SaleHelper::order(['company_id' => $company->getKey()]);

    setSalesEntitlement($company, false);

    expect(fn () => app(Invoicer::class)->createInvoice($order->refresh()))
        ->toThrow(PluginNotEntitledException::class)
        ->and(fn () => app(Invoicer::class)->invoiceOrder($order->refresh(), ['advance_payment_method' => AdvancedPayment::DELIVERED->value]))
        ->toThrow(PluginNotEntitledException::class)
        ->and($order->refresh()->accountMoves()->count())->toBe(0);
});
