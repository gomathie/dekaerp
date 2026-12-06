<?php

use Illuminate\Support\Facades\Validator;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Rules\PermittedCurrency;

require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
});

/**
 * Company currencies (CR-6, 2026-11-13). Pinned: no list changes nothing (no
 * backfill, so existing companies keep invoicing in any active currency), and
 * a list never hides the company's own base currency.
 */
function companyCurrencyFixture(): array
{
    $base = Currency::factory()->create(['name' => 'ZZA', 'active' => true]);
    $usd = Currency::factory()->create(['name' => 'ZZB', 'active' => true]);
    $other = Currency::factory()->create(['name' => 'ZZC', 'active' => true]);

    $company = Company::factory()->create(['currency_id' => $base->getKey()]);

    return [$company, $base, $usd, $other];
}

it('allows every active currency while the company has no list', function () {
    [$company, $base, $usd, $other] = companyCurrencyFixture();

    $ids = Currency::query()->active()->permittedFor((int) $company->getKey())->pluck('id')->all();

    expect($ids)->toContain($base->getKey(), $usd->getKey(), $other->getKey());
});

it('narrows to the list and always keeps the base currency', function () {
    [$company, $base, $usd, $other] = companyCurrencyFixture();

    $company->permittedCurrencies()->sync([$usd->getKey()]);

    $ids = Currency::query()->active()->permittedFor((int) $company->getKey())->pluck('id')->all();

    expect($ids)->toContain($base->getKey(), $usd->getKey())
        ->and($ids)->not->toContain($other->getKey());
});

it('does not let one company list narrow another company', function () {
    [$company, , $usd, $other] = companyCurrencyFixture();
    $neighbour = Company::factory()->create();

    $company->permittedCurrencies()->sync([$usd->getKey()]);

    expect(Currency::query()->permittedFor((int) $neighbour->getKey())->pluck('id')->all())
        ->toContain($other->getKey());
});

/*
 * The API rule (CR-6): what the screens hide must also be refused by the API,
 * and a body company_id with a wider list must not widen the active company's.
 */
function permittedCurrencyPasses(PermittedCurrency $rule, int $currencyId): bool
{
    return Validator::make(['currency_id' => $currencyId], ['currency_id' => [$rule]])->passes();
}

it('refuses through the API rule a currency outside the company list', function () {
    [$company, $base, $usd, $other] = companyCurrencyFixture();
    $company->permittedCurrencies()->sync([$usd->getKey()]);

    $rule = new PermittedCurrency($company->getKey());

    expect(permittedCurrencyPasses($rule, (int) $usd->getKey()))->toBeTrue()
        ->and(permittedCurrencyPasses($rule, (int) $base->getKey()))->toBeTrue()
        ->and(permittedCurrencyPasses($rule, (int) $other->getKey()))->toBeFalse();
});

it('does not let a body company with no list widen the active company list', function () {
    [$company, , $usd, $other] = companyCurrencyFixture();
    $company->permittedCurrencies()->sync([$usd->getKey()]);
    $open = Company::factory()->create();

    $rule = new PermittedCurrency($company->getKey(), $open->getKey());

    expect(permittedCurrencyPasses($rule, (int) $other->getKey()))->toBeFalse();
});
