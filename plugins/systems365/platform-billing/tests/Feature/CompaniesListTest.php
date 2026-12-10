<?php

use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PlanResource\Pages\ListPlans;
use Systems365\PlatformBilling\Services\PlanCatalog;
use Systems365\PlatformBilling\Services\SubscriptionDrafts;
use Systems365\PluginManager\Models\Plugin;
use Systems365\Security\Filament\Resources\CompanyResource\Pages\ListCompanies;
use Systems365\Security\Models\Company as SecurityCompany;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';

/**
 * The companies list (user-approved design, 2026-12-10): installation staff
 * see each company's account, plan, users and modules on one row, and tabs
 * to find commercial, test and unfinished companies, instead of a long
 * scroll of columns. The columns come from three plugins through
 * CompanySchemaRegistry; this suite loads all three.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
});

function companiesListSuperAdmin(): User
{
    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    Auth::shouldUse('web');
    Auth::guard('web')->login($admin);
    FilamentHelper::bootAdminPanel();

    return $admin;
}

function companiesListCompany(array $attributes = []): SecurityCompany
{
    // is_active set explicitly: the factory picks it at random, and a
    // switched-off company is "closed", never "needs attention".
    $company = Company::factory()->create(array_merge([
        'phone'     => '+260211234567',
        'mobile'    => '+260977234567',
        'is_active' => true,
    ], $attributes));

    return SecurityCompany::query()->findOrFail($company->getKey());
}

it('shows the account, plan, users and modules of each company to installation staff', function () {
    $admin = companiesListSuperAdmin();

    $subscribed = companiesListCompany(['name' => 'Plan Co']);
    $ended = companiesListCompany(['name' => 'Ended Co']);
    $ended->forceFill(['account_type' => 'test', 'test_ends_at' => now()->subDays(2)])->save();

    $plan = app(PlanCatalog::class)->createPlan($admin, [
        'name'            => 'Growth',
        'code'            => 'growth-list',
        'amount'          => '10.00',
        'interval_months' => 1,
    ]);
    app(SubscriptionDrafts::class)->create($admin, $subscribed, $plan->prices()->firstOrFail(), new DateTimeImmutable('2026-11-10T00:00:00Z'));

    $installed = Plugin::query()->where('is_installed', true)->count();
    $granted = DB::table('company_plugin')->where('company_id', $subscribed->getKey())->count();

    Livewire::test(ListCompanies::class)
        ->assertTableColumnVisible('account_type')
        ->assertTableColumnStateSet('account_type', 'Commercial', $subscribed)
        ->assertTableColumnStateSet('account_type', 'Test ended '.$ended->test_ends_at->translatedFormat('j M Y'), $ended)
        ->assertTableColumnStateSet('billing_plan', 'Growth', $subscribed)
        ->assertTableColumnStateSet('billing_plan', 'No plan', $ended)
        ->assertTableColumnStateSet('seats_used', '0', $ended)
        ->assertTableColumnStateSet('granted_modules', $granted.' of '.$installed, $subscribed);
});

it('sorts companies into commercial, test and needs attention tabs', function () {
    companiesListSuperAdmin();

    $commercial = companiesListCompany(['name' => 'Commercial Co']);
    $running = companiesListCompany(['name' => 'Running Test Co']);
    $running->forceFill(['account_type' => 'test', 'test_ends_at' => now()->addDays(10)])->save();

    Livewire::test(ListCompanies::class)
        ->set('activeTab', 'test')
        ->assertCanSeeTableRecords([$running])
        ->assertCanNotSeeTableRecords([$commercial])
        ->set('activeTab', 'commercial')
        ->assertCanSeeTableRecords([$commercial])
        ->assertCanNotSeeTableRecords([$running])
        // Neither has an administrator yet, so both still need setting up.
        ->set('activeTab', 'attention')
        ->assertCanSeeTableRecords([$commercial, $running]);
});

it('opens only the current settings group and offers a setting search on settings pages only', function () {
    companiesListSuperAdmin();

    $settings = (string) FilamentView::renderHook(PanelsRenderHook::PAGE_SUB_NAVIGATION_SIDEBAR_BEFORE, scopes: [ListCompanies::class]);
    $billing = (string) FilamentView::renderHook(PanelsRenderHook::PAGE_SUB_NAVIGATION_SIDEBAR_BEFORE, scopes: [ListPlans::class]);

    expect($settings)->toContain('fi-settings-menu-search')
        ->toContain('Find a setting')
        ->and($billing)->not->toContain('fi-settings-menu-search');
});
