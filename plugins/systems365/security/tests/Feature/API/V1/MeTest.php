<?php

use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\AppCapabilities;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';

/**
 * `GET /me` for the mobile app (plan MA-A3, 2026-12-18): the person, the
 * companies they are a member of, and per company the work areas the app may
 * show, each decided by the module's own web rule for that company.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('invoices');
    PluginAccess::flush();
});

function revokeAppModule(string $plugin, Company $company): void
{
    DB::table('company_plugin')
        ->where('company_id', $company->getKey())
        ->where('plugin_id', Plugin::query()->where('name', $plugin)->value('id'))
        ->delete();

    PluginAccess::flush();
}

it('needs a signed-in person', function (): void {
    $this->getJson(route('admin.api.v1.me'))->assertUnauthorized();
});

it('names the person and lists only the companies they are a member of', function (): void {
    $member = Company::factory()->create(['name' => 'Northstar Logistics']);
    Company::factory()->create(['name' => 'Someone Else Ltd']);

    $user = CompanyHelper::actingAsCompanyUser($member);
    $user->forceFill(['username' => 'ama', 'language' => 'fr'])->saveQuietly();

    $response = $this->getJson(route('admin.api.v1.me'))->assertOk();

    expect($response->json('user'))->toBe([
        'id'       => $user->id,
        'name'     => $user->name,
        'email'    => $user->email,
        'username' => 'ama',
        'language' => 'fr',
    ])
        ->and($response->json('companies'))->toHaveCount(1)
        ->and($response->json('companies.0.id'))->toBe($member->id)
        ->and($response->json('companies.0.currency'))->toBe($member->currency?->name)
        ->and($response->json('companies.0.timezone'))->toBe(config('app.timezone'))
        ->and($response->json('default_company_id'))->toBe($member->id)
        ->and(array_keys($response->json('capabilities')))->toBe([$member->id]);
});

/**
 * Widened 2026-12-21 (plan 13 GF-11): gate_collections_for_others (agreed
 * in GF-7 but missing from the list, so never sent), day_close and differences.
 * Widened 2026-12-22: the seven gate duty flags the app reads (plan 13 §8).
 */
it('sends every flag of the app contract, each a boolean', function (): void {
    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company);

    $flags = $this->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities.'.$company->id);

    expect(array_keys($flags))->toBe([
        'owner_home', 'approvals', 'push', 'driver', 'accounting', 'payments', 'expenses',
        'inventory', 'transfers', 'stock_count', 'manufacturing', 'quality_check', 'procedures',
        'gate_collections_for_others', 'day_close', 'differences',
        'gate_sale', 'gate_loading', 'invoice_waiting', 'gate_collections', 'handover', 'materials', 'bagger_register',
        'fleet_booking', 'fleet_booking_review',
    ])
        ->and(array_filter($flags, fn ($value): bool => ! is_bool($value)))->toBe([])
        ->and($flags['accounting'])->toBeFalse()
        ->and($flags['approvals'])->toBeFalse();
});

it('keeps push and driver off while the server has no rule for them, and procedures off without the module', function (): void {
    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company);

    $flags = $this->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities.'.$company->id);

    expect($flags['push'])->toBeFalse()
        ->and($flags['driver'])->toBeFalse()
        ->and($flags['procedures'])->toBeFalse();
});

it('turns approvals on when the person may decide any approval type', function (): void {
    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company);

    AppCapabilities::approval('expense', fn (): bool => true);

    try {
        expect($this->getJson(route('admin.api.v1.me'))->json('capabilities.'.$company->id.'.approvals'))->toBeTrue();
    } finally {
        AppCapabilities::approval('expense', fn (): bool => false);
    }
});

it('decides each flag per company with the module switch of that company', function (): void {
    $withAccounts = Company::factory()->create();
    $withoutAccounts = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser([$withAccounts, $withoutAccounts], ['view_any_account_invoice']);
    revokeAppModule('accounts', $withoutAccounts);

    $capabilities = $this->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities');

    expect($capabilities[(string) $withAccounts->id]['accounting'])->toBeTrue()
        ->and($capabilities[(string) $withoutAccounts->id]['accounting'])->toBeFalse();
});

it('offers payments only to someone who may record a payment and update the invoice', function (): void {
    $company = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, ['view_any_account_invoice', 'update_account_invoice']);

    expect($this->getJson(route('admin.api.v1.me'))->json('capabilities.'.$company->id.'.payments'))->toBeFalse();

    CompanyHelper::actingAsCompanyUser($company, ['view_any_account_invoice', 'update_account_invoice', 'create_invoice_payment']);

    expect($this->getJson(route('admin.api.v1.me'))->json('capabilities.'.$company->id.'.payments'))->toBeTrue();
});

it('offers expenses with the expense create permission and the invoices module', function (): void {
    $company = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, ['create_invoice_expense']);

    expect($this->getJson(route('admin.api.v1.me'))->json('capabilities.'.$company->id.'.expenses'))->toBeTrue();

    revokeAppModule('invoices', $company);

    expect($this->getJson(route('admin.api.v1.me'))->json('capabilities.'.$company->id.'.expenses'))->toBeFalse();
});

it('keeps owner home off for someone whose dashboard switch is off', function (): void {
    $company = Company::factory()->create();

    $user = CompanyHelper::actingAsCompanyUser($company, ['view_any_account_invoice']);
    $user->forceFill(['can_see_dashboard' => false])->saveQuietly();

    expect($this->getJson(route('admin.api.v1.me'))->json('capabilities.'.$company->id.'.owner_home'))->toBeFalse();
});

it('answers a read-only token', function (): void {
    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company);

    Sanctum::actingAs($user, ['read']);

    $this->getJson(route('admin.api.v1.me'))->assertOk();
});

it('reads a broken capability rule as not allowed, without failing the session', function (): void {
    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company);

    AppCapabilities::flag('push', fn (): bool => throw new RuntimeException('boom'));

    try {
        expect($this->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities.'.$company->id.'.push'))->toBeFalse();
    } finally {
        AppCapabilities::forget('push');
    }
});
