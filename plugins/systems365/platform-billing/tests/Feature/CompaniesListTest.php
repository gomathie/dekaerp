<?php

use Filament\Actions\Testing\TestAction;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PlanResource\Pages\ListPlans;
use Systems365\PlatformBilling\Services\PlanCatalog;
use Systems365\PlatformBilling\Services\SubscriptionDrafts;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Services\PluginEntitlementService;
use Systems365\Security\Filament\Resources\CompanyResource\Pages\ListCompanies;
use Systems365\Security\Filament\Resources\CompanyResource\Pages\ViewCompany;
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

/**
 * The company page (user-approved design, 2026-12-10): staff get one tab per
 * job, filled by the plugin that owns it, with status chips under the name.
 */
it('opens a company on tabs with its status under the name for installation staff', function () {
    companiesListSuperAdmin();
    $company = companiesListCompany(['name' => 'Tabbed Co']);

    Livewire::test(ViewCompany::class, ['record' => $company->getKey()])
        ->assertOk()
        ->assertSee('Overview')
        ->assertSee('Plan and billing')
        ->assertSee('Users and logins')
        ->assertSee('Branches')
        ->assertSee('No administrator yet')
        ->assertSee('Commercial account. Nothing is invoiced until a plan starts.');
});

/**
 * Demo feedback (2026-12-18): staff saw the seats on Plan and billing but not
 * what the company pays. The tab names the plan, the amount, the interval and
 * the status from the subscription, or says where to start one.
 */
it('shows the plan, the price and the status on the company\'s plan and billing tab', function () {
    $admin = companiesListSuperAdmin();
    $subscribed = companiesListCompany(['name' => 'Priced Co']);
    $none = companiesListCompany(['name' => 'Unpriced Co']);

    $plan = app(PlanCatalog::class)->createPlan($admin, [
        'name'            => 'Growth Priced',
        'code'            => 'growth-priced',
        'amount'          => '49.00',
        'interval_months' => 1,
    ]);
    app(SubscriptionDrafts::class)->create($admin, $subscribed, $plan->prices()->firstOrFail(), new DateTimeImmutable('2026-11-10T00:00:00Z'));

    Livewire::test(ViewCompany::class, ['record' => $subscribed->getKey()])
        ->assertOk()
        ->assertSee('Plan: Growth Priced, 49.00 USD, Monthly. Status: Draft.');

    Livewire::test(ViewCompany::class, ['record' => $none->getKey()])
        ->assertOk()
        ->assertSee('No subscription yet. Start one under Settings, the Billing tab, Subscriptions, New Subscription.');
});

it('changes a company\'s modules from its page through the grant service', function () {
    companiesListSuperAdmin();
    $company = companiesListCompany(['name' => 'Modules Co']);

    // A module of its own that nothing depends on: this suite installs few
    // plugins, so the company may hold no grant that could be removed.
    $leaf = Plugin::query()->create([
        'name'         => 'companies-list-leaf',
        'is_installed' => true,
        'is_active'    => true,
    ]);

    DB::table('company_plugin')->insert([
        'company_id' => $company->getKey(),
        'plugin_id'  => $leaf->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $keep = DB::table('company_plugin')->where('company_id', $company->getKey())->pluck('plugin_id')->map(fn ($id): int => (int) $id)->all();

    app(PluginEntitlementService::class)->assertCanSyncForCompany($company, array_values(array_diff($keep, [$leaf->id])));

    $page = Livewire::test(ViewCompany::class, ['record' => $company->getKey()]);

    // The button group sits inside the page's tabs, so its key carries the
    // tab path; look it up rather than spell that path out. The action is
    // addressed by that path inside the infolist schema, without the
    // schema's own name in front.
    $actionsKey = $page->instance()->getSchema('infolist')
        ->getComponent(fn ($component): bool => $component->getKey(isAbsolute: false) === 'companyModules', withActions: false, withHidden: true)
        ?->getKey();

    expect($actionsKey)->not->toBeNull();

    $page
        ->callAction(
            TestAction::make('changeCompanyModules')->schemaComponent(str($actionsKey)->after('infolist.')->toString(), 'infolist'),
            data: ['modules' => array_values(array_diff($keep, [$leaf->id]))],
        )
        ->assertNotified('Modules saved');

    expect(DB::table('company_plugin')->where('company_id', $company->getKey())->where('plugin_id', $leaf->id)->exists())->toBeFalse();
});
