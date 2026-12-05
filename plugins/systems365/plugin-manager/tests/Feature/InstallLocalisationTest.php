<?php

use Systems365\PluginManager\Console\Commands\InstallERP;
use Systems365\Support\Models\Country;
use Systems365\Support\Models\Currency;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
});

/**
 * UF-009 (user, 2026-12-01): erp:install takes --country and --currency.
 * --currency wins, else the country's own currency; an unknown code is an
 * error, never a silent fallback; with neither, nothing is chosen and the
 * install keeps its old behaviour.
 */
it('takes the country currency when only a country is given', function (): void {
    $country = Country::query()->whereNotNull('currency_id')->firstOrFail();

    $resolved = InstallERP::resolveLocalisation(strtolower($country->code), null);

    expect($resolved['error'])->toBeNull()
        ->and($resolved['country']->id)->toBe($country->id)
        ->and($resolved['currency']->id)->toBe($country->currency_id);
});

it('lets an explicit currency win over the country currency', function (): void {
    $country = Country::query()->whereNotNull('currency_id')->firstOrFail();
    $other = Currency::query()->whereKeyNot($country->currency_id)->firstOrFail();

    $resolved = InstallERP::resolveLocalisation($country->code, $other->name);

    expect($resolved['error'])->toBeNull()
        ->and($resolved['country']->id)->toBe($country->id)
        ->and($resolved['currency']->id)->toBe($other->id);
});

it('refuses an unknown country or currency code', function (): void {
    expect(InstallERP::resolveLocalisation('ZZZ', null)['error'])->toBe('Unknown country code: ZZZ')
        ->and(InstallERP::resolveLocalisation(null, 'XXQ')['error'])->toBe('Unknown currency code: XXQ');
});

it('chooses nothing when neither option is given', function (): void {
    expect(InstallERP::resolveLocalisation(null, null))
        ->toBe(['country' => null, 'currency' => null, 'error' => null]);
});
