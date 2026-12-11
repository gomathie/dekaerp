<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\PlatformBilling\Listeners\StartPlanAtOnboarding;
use Systems365\PlatformBilling\Models\Plan;
use Systems365\PlatformBilling\Models\Price;
use Systems365\PlatformBilling\Models\Subscription;
use Systems365\PluginManager\Models\Plugin;
use Systems365\Security\Filament\Resources\CompanyResource\Pages\CreateCompany;
use Systems365\Security\Models\User;
use Systems365\Security\Services\CompanyAdminRoleProvisioner;
use Systems365\Security\Services\CompanyOnboarding;
use Systems365\Security\Settings\UserSettings;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';

/**
 * CR-4 (comprehensive review plan): the plan is chosen on the create-company
 * form and starts in the same transaction as the company. Pinned: the plan's
 * seat limit applies at once, no plan means no subscription, and a test
 * company given a plan is refused and rolled back rather than half-created.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
    app(CompanyAdminRoleProvisioner::class)->provision();
    settings(UserSettings::class)->enable_user_invitation = true;
    settings(UserSettings::class)->save();
    Mail::fake();
});

function onboardingSuperAdmin(): User
{
    $actor = User::query()->where('email', 'admin@example.com')->firstOrFail();
    Auth::shouldUse('web');
    Auth::guard('web')->login($actor);

    return $actor;
}

function onboardingPrice(): Price
{
    $plan = Plan::query()->create([
        'name'             => 'Onboarding plan',
        'code'             => 'onboarding-'.uniqid(),
        'included_plugins' => [],
        'seat_limit'       => 4,
    ]);

    return Price::query()->create([
        'plan_id'         => $plan->id,
        'currency'        => config('platform-billing.currency'),
        'interval_months' => 1,
        'amount_minor'    => 2500,
    ]);
}

it('starts the plan chosen on the form when the company is created', function () {
    $actor = onboardingSuperAdmin();
    $price = onboardingPrice();

    $company = app(CompanyOnboarding::class)->create(
        $actor,
        ['name' => 'Plan at creation', 'email' => 'plan@onboarding.test'],
        'owner@onboarding.test',
        options: ['onboarding_price_id' => $price->id],
    )['company'];

    $subscription = Subscription::withoutGlobalScopes()->where('company_id', $company->id)->sole();

    expect($subscription->status)->toBe('active')
        ->and((int) $subscription->price_id)->toBe((int) $price->id)
        ->and((int) Company::withoutGlobalScopes()->find($company->id)->seat_limit)->toBe(4);
});

it('creates no subscription when no plan is chosen', function () {
    $actor = onboardingSuperAdmin();

    $company = app(CompanyOnboarding::class)->create(
        $actor,
        ['name' => 'No plan yet', 'email' => 'none@onboarding.test'],
        'owner-none@onboarding.test',
    )['company'];

    expect(Subscription::withoutGlobalScopes()->where('company_id', $company->id)->exists())->toBeFalse();
});

it('reads the plan list once when the create-company form renders', function () {
    // Sentry DEKAERP-2M: options, required and the helper text each ran the
    // same price query, three or four times per render.
    onboardingSuperAdmin();
    onboardingPrice();

    $priceQueries = 0;

    DB::listen(function ($query) use (&$priceQueries): void {
        if (str_contains($query->sql, 'from "platform_billing_prices"')) {
            $priceQueries++;
        }
    });

    Livewire::test(CreateCompany::class)
        ->assertFormFieldExists('onboarding_price_id');

    expect($priceQueries)->toBe(1);
});

/**
 * A plan whose only module is one installed, non-core plugin.
 */
function onboardingPriceWithModule(): array
{
    // This suite installs no optional module, so the plan gets one of its own.
    $plugin = Plugin::query()->firstOrCreate(
        ['name' => 'onboarding-plan-module'],
        ['author' => 'DEKA', 'is_active' => true, 'is_installed' => true, 'latest_version' => '1.0.0'],
    );

    $price = onboardingPrice();
    $price->plan->forceFill(['included_plugins' => [$plugin->name]])->save();

    return [$price, (int) $plugin->id];
}

function onboardingPageFields(string $name): array
{
    return [
        'name'                => $name,
        'email'               => str($name)->slug().'@onboarding.test',
        'currency_id'         => Currency::query()->where('active', true)->firstOrFail()->id,
        'phone'               => '+260971234567',
        'mobile'              => '+260961234567',
        'administrator_email' => 'owner-'.str($name)->slug().'@onboarding.test',
    ];
}

/**
 * U124 (CR-6 check, 2026-12-03): the module boxes used to start empty, so a
 * company could be created with nothing it could use.
 */
it('starts a new company with every installed module ticked', function () {
    FilamentHelper::bootAdminPanel();
    onboardingSuperAdmin();

    $installed = Plugin::query()->where('is_installed', true)->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
    $state = collect(Livewire::test(CreateCompany::class)->get('data.company_modules'))->map(fn ($id): int => (int) $id)->sort()->values()->all();

    expect($state)->toBe($installed);
});

/**
 * Plugin Manager saves the ticked boxes after the plan has started and
 * replaces the company's modules with them. Choosing a plan ticks its
 * modules, so the company keeps what it pays for.
 */
it('ticks the chosen plan modules and keeps them on the new company', function () {
    FilamentHelper::bootAdminPanel();
    onboardingSuperAdmin();
    [$price, $pluginId] = onboardingPriceWithModule();

    $page = Livewire::test(CreateCompany::class)
        ->fillForm([...onboardingPageFields('Plan modules ticked'), 'onboarding_price_id' => $price->id]);

    expect(array_map('intval', $page->get('data.company_modules')))->toContain($pluginId);

    $page->call('create')->assertHasNoFormErrors();

    $company = Company::withoutGlobalScopes()->where('name', 'Plan modules ticked')->firstOrFail();

    expect(DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $pluginId)->exists())->toBeTrue();
});

it('refuses a new company whose plan modules were unticked', function () {
    FilamentHelper::bootAdminPanel();
    onboardingSuperAdmin();
    [$price] = onboardingPriceWithModule();

    Livewire::test(CreateCompany::class)
        ->fillForm([...onboardingPageFields('Plan modules unticked'), 'onboarding_price_id' => $price->id])
        ->fillForm(['company_modules' => []])
        ->call('create')
        ->assertHasFormErrors(['onboarding_price_id']);

    expect(Company::withoutGlobalScopes()->where('name', 'Plan modules unticked')->exists())->toBeFalse();
});

it('refuses a plan on a test company and rolls the company back', function () {
    $actor = onboardingSuperAdmin();
    $price = onboardingPrice();

    expect(fn () => app(CompanyOnboarding::class)->create(
        $actor,
        ['name' => 'Test with plan', 'email' => 'test@onboarding.test', 'account_type' => 'test', 'test_days' => 14],
        'owner-test@onboarding.test',
        options: ['onboarding_price_id' => $price->id],
    ))->toThrow(ValidationException::class, StartPlanAtOnboarding::ONLY_COMMERCIAL);

    expect(Company::withoutGlobalScopes()->where('name', 'Test with plan')->exists())->toBeFalse();
});

/**
 * Production, 2026-12-11: a plan chosen and then hidden by switching the
 * account to Test still reached onboarding, which refused it on a field
 * nobody could see; Create rolled back with no message. The page now passes
 * only what the form shows, so the test company is created without a plan.
 */
it('creates a test company when a plan was picked before switching to test', function () {
    FilamentHelper::bootAdminPanel();
    onboardingSuperAdmin();
    $price = onboardingPrice();

    Livewire::test(CreateCompany::class)
        ->fillForm([...onboardingPageFields('Switched to test'), 'onboarding_price_id' => $price->id])
        ->fillForm(['account_type' => 'test', 'test_days' => 14])
        ->call('create')
        ->assertHasNoFormErrors();

    $company = Company::withoutGlobalScopes()->where('name', 'Switched to test')->firstOrFail();

    expect($company->account_type)->toBe('test')
        ->and(Subscription::query()->where('company_id', $company->id)->exists())->toBeFalse();
});
