<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\AmountType;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\TaxIncludeOverride;
use Systems365\Account\Enums\TypeTaxUse;
use Systems365\Account\Settings\TaxesSettings;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-044e (upstream #1791): a tax saved through the form gets
 * `price_include_override = default`, which `Tax::price_include` read as
 * "excluded", ignoring the company's Tax included setting. A tax-included
 * company's new taxes were added on top of the price. Default now follows
 * the setting, exactly like no value.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    AccountHelper::actingAsAdmin();
});

function taxIncludedCompanySetting(TaxIncludeOverride $value): void
{
    $settings = app(TaxesSettings::class);
    $settings->account_price_include = $value;
    $settings->save();
}

it('treats a default tax like no value: it follows the company setting', function (TaxIncludeOverride $companySetting, bool $included) {
    taxIncludedCompanySetting($companySetting);

    expect(AccountHelper::tax(15, include: TaxIncludeOverride::DEFAULT)->price_include)->toBe($included)
        ->and(AccountHelper::tax(15)->forceFill(['price_include_override' => null])->price_include)->toBe($included);
})->with([
    'tax included company' => [TaxIncludeOverride::TAX_INCLUDED, true],
    'tax excluded company' => [TaxIncludeOverride::TAX_EXCLUDED, false],
]);

it('keeps an explicit choice on the tax, whatever the company setting', function () {
    taxIncludedCompanySetting(TaxIncludeOverride::TAX_INCLUDED);

    expect(AccountHelper::tax(15, include: TaxIncludeOverride::TAX_EXCLUDED)->price_include)->toBeFalse();

    taxIncludedCompanySetting(TaxIncludeOverride::TAX_EXCLUDED);

    expect(AccountHelper::tax(15, include: TaxIncludeOverride::TAX_INCLUDED)->price_include)->toBeTrue();
});

it('extracts a default tax from the price in a company whose prices include tax', function () {
    taxIncludedCompanySetting(TaxIncludeOverride::TAX_INCLUDED);

    $tax = AccountHelper::taxWithAccounts(10, AmountType::PERCENT, TypeTaxUse::SALE, TaxIncludeOverride::DEFAULT);

    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 110, taxes: [$tax]);

    AccountHelper::post($invoice);

    expect((float) $invoice->refresh()->amount_untaxed)->toBe(100.0)
        ->and((float) $invoice->amount_tax)->toBe(10.0)
        ->and((float) $invoice->amount_total)->toBe(110.0);
});
