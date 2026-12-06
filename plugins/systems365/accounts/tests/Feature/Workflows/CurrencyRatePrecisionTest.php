<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Services\MoveWorkflow;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Support\Models\Currency;
use Systems365\Support\Models\CurrencyRate;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * 2026-12-04 (CR-6 DRC check on production): a CDF company's USD invoice
 * stored its rate, about 0.00044 USD per CDF, in a four-decimal column as
 * 0.0000, and USD 100 was booked as 100 CDF. Rates are now kept to twelve
 * decimals in the rate table, on invoices and on orders.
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

it('ignores a shared rate on the company\'s own currency and prefers the company\'s own rates', function () {
    // v1.18.38 production: a shared CDF row (2,260.96 per USD, another
    // scale) divided a CDF company's USD rate, and USD 100 was booked as
    // 519 million CDF.
    $own = AccountHelper::company()->currency;
    $foreign = Currency::query()->whereKeyNot($own->getKey())->firstOrFail();

    // Inserted directly: the model stamps the session's company on a null
    // company_id, and these rows must stay shared.
    $shared = fn (Currency $currency, float $rate, string $date) => DB::table('currency_rates')->insert([
        'currency_id' => $currency->getKey(),
        'company_id'  => null,
        'rate'        => $rate,
        'name'        => $date,
        'creator_id'  => DB::table('users')->value('id'),
        'created_at'  => now(),
        'updated_at'  => now(),
    ]);

    $shared($own, 2260.96, now()->subDays(3)->toDateString());
    AccountHelper::setCurrencyRate($foreign, 0.000442, now()->subDays(2)->toDateString());
    // A newer shared row for the foreign currency is on the shared scale and
    // must not replace the company's own rate.
    $shared($foreign, 1.0, now()->subDay()->toDateString());

    expect((float) $own->getConversionRate($own, $foreign, AccountHelper::company()))->toBe(0.000442);

    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner(), null, ['currency_id' => $foreign->getKey()]);

    expect((float) $invoice->refresh()->invoice_currency_rate)->toBe(0.000442);
});

it('keeps a weak company currency rate and books the invoice at that rate', function () {
    $foreign = AccountHelper::otherCurrency();
    $rate = AccountHelper::setCurrencyRate($foreign, 0.000442286, now()->subDay()->toDateString());

    expect((float) CurrencyRate::query()->findOrFail($rate->getKey())->rate)->toBe(0.000442286);

    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner(), null, ['currency_id' => $foreign->getKey()]);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 100);
    AccountHelper::compute($invoice);

    $invoice->refresh();
    $line = $invoice->lines->firstWhere('display_type', DisplayType::PRODUCT);

    expect((float) $invoice->invoice_currency_rate)->toBe(0.000442286)
        // 100 in the invoice's currency at 0.000442286 per company unit.
        ->and(abs((float) $line->balance))->toBe(round(100 / 0.000442286, 2));
});

it('refuses to confirm an invoice in another currency that has no exchange rate', function () {
    // #434 on production (v1.18.38): a rate of 0 posted USD 100 as 100 CDF
    // with nothing on screen.
    $foreign = AccountHelper::otherCurrency();
    AccountHelper::setCurrencyRate($foreign, 0.5, now()->subDay()->toDateString());

    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner(), null, ['currency_id' => $foreign->getKey()]);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 100);
    AccountHelper::compute($invoice);

    DB::table('accounts_account_moves')->where('id', $invoice->getKey())->update(['invoice_currency_rate' => 0]);

    expect(fn () => app(MoveWorkflow::class)->post($invoice->refresh()))
        ->toThrow(Exception::class, __('accounts::account-manager.post-action-validate.rate-missing', ['currency' => $foreign->name]));

    expect($invoice->refresh()->state)->toBe(MoveState::DRAFT);
});
