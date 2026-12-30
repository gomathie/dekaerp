<?php

use Systems365\Support\Models\Currency;
use Systems365\Support\Models\CurrencyRate;
use Systems365\Support\Services\CompanyContext;

require_once __DIR__.'/../../../Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../Helpers/TestBootstrapHelper.php';

/**
 * UF-046c (upstream #1875): currency rates had no company scope, so the API
 * listed, showed, changed and deleted another company's own rates for anyone
 * who could see the currency. A company's rate is now visible only in that
 * company; shared rates (no company) stay visible to all, and
 * Currency::resolveRate() still reads the given company's rate past the scopes.
 */
beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();
    SecurityHelper::disableUserEvents();
});

afterEach(fn () => SecurityHelper::restoreUserEvents());

it('answers 404 for another company\'s rate', function () {
    $ownCompany = CompanyHelper::company();
    $otherCompany = CompanyHelper::company();
    $currency = Currency::factory()->create();

    $foreign = CurrencyRate::withoutGlobalScopes()->create([
        'currency_id' => $currency->id,
        'company_id'  => $otherCompany->id,
        'name'        => now()->toDateString(),
        'rate'        => 2.5,
    ]);
    $shared = CurrencyRate::withoutGlobalScopes()->create([
        'currency_id' => $currency->id,
        'company_id'  => null,
        'name'        => now()->subDay()->toDateString(),
        'rate'        => 3.5,
    ]);

    $user = SecurityHelper::authenticateWithPermissions(['view_support_currency', 'update_support_currency', 'delete_support_currency']);
    $user->forceFill(['default_company_id' => $ownCompany->id])->saveQuietly();
    $user->allowedCompanies()->sync([$ownCompany->id]);
    app()->forgetInstance(CompanyContext::class);

    $headers = ['X-Company-Id' => $ownCompany->id];
    $route = fn (string $action, $rate = null) => route(
        "admin.api.v1.support.currencies.rates.{$action}",
        array_filter(['currency' => $currency->id, 'rate' => $rate?->id]),
    );

    $ids = collect($this->getJson($route('index'), $headers)->assertOk()->json('data'))->pluck('id');

    expect($ids)->toContain($shared->id)->not->toContain($foreign->id);

    $this->getJson($route('show', $foreign), $headers)->assertNotFound();
    $this->patchJson($route('update', $foreign), ['rate' => 9], $headers)->assertNotFound();
    $this->deleteJson($route('destroy', $foreign), [], $headers)->assertNotFound();

    $stored = CurrencyRate::withoutGlobalScopes()->find($foreign->id);

    expect($stored)->not->toBeNull()
        ->and((float) $stored->rate)->toBe(2.5);

    $this->getJson($route('show', $shared), $headers)->assertOk();
});

it('still reads a given company\'s own rate past the scopes', function () {
    $ownCompany = CompanyHelper::company();
    $otherCompany = CompanyHelper::company();
    $currency = Currency::factory()->create();

    CurrencyRate::withoutGlobalScopes()->create([
        'currency_id' => $currency->id,
        'company_id'  => $otherCompany->id,
        'name'        => now()->toDateString(),
        'rate'        => 4,
    ]);

    CompanyHelper::actingAsCompanyUser($ownCompany, ['view_support_currency']);

    $companyCurrency = Currency::query()->withoutGlobalScopes()->findOrFail($otherCompany->currency_id);

    expect((float) $currency->getConversionRate(fromCurrency: $companyCurrency, toCurrency: $currency, company: $otherCompany))->toBe(4.0)
        ->and($companyCurrency->canConvertTo($currency, $otherCompany))->toBeTrue()
        ->and(CurrencyRate::query()->where('company_id', $otherCompany->id)->exists())->toBeFalse()
        ->and(CurrencyRate::withoutGlobalScopes()->where('company_id', $otherCompany->id)->exists())->toBeTrue();
});
