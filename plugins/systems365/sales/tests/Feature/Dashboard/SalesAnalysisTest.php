<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Livewire\Livewire;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Filament\Clusters\Reporting\Pages\SalesAnalysis;
use Systems365\Sale\Models\Order;
use Systems365\Support\Filament\Tables\MonthGroup;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

/**
 * Sales analysis (reports plan R2, 2026-11-13): the permission it checks is
 * the one Shield generates, it needs that permission, and it renders.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    PluginAccess::flush();
});

it('generates the permission name the sales analysis checks', function (): void {
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($generated)->toContain('page_sale_sales_analysis');
});

it('opens only with the permission, and renders', function (): void {
    $company = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, []);
    expect(SalesAnalysis::canAccess())->toBeFalse();

    CompanyHelper::actingAsCompanyUser($company, ['page_sale_sales_analysis']);
    expect(SalesAnalysis::canAccess())->toBeTrue();

    FilamentHelper::bootAdminPanel();
    Livewire::test(SalesAnalysis::class)->call('showReport')->assertOk();
});

/**
 * Sentry DEKAERP-2G (2026-12-01): grouped by month, each month's subtotal
 * compared the order date with the group key "2026-06", which PostgreSQL
 * refuses. Each month's subtotal now filters by that month's date range.
 */
it('totals each month when grouped by month', function (): void {
    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, ['page_sale_sales_analysis']);

    SaleHelper::order([
        'company_id'     => $company->getKey(),
        'user_id'        => $user->getKey(),
        'state'          => OrderState::SALE,
        'date_order'     => '2026-06-15 10:00:00',
        'amount_untaxed' => 120,
        'amount_total'   => 120,
        'currency_rate'  => 1,
    ]);

    FilamentHelper::bootAdminPanel();

    Livewire::test(SalesAnalysis::class)
        ->call('showReport')
        ->set('tableGrouping', 'date_order')
        ->assertOk()
        ->assertSee('June 2026');

    $june = MonthGroup::scope(Order::query(), 'date_order', '2026-06')->where('company_id', $company->getKey());

    expect($june->count())->toBe(1)
        ->and(MonthGroup::scope(Order::query(), 'date_order', '2026-07')->where('company_id', $company->getKey())->count())->toBe(0)
        ->and(MonthGroup::scope(Order::query(), 'date_order', 'nonsense')->count())->toBe(0);
});
