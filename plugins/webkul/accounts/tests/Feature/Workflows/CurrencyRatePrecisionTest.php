<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Webkul\Account\Enums\DisplayType;
use Webkul\Account\Enums\MoveType;
use Webkul\PluginManager\Models\Plugin;
use Webkul\PluginManager\Package;
use Webkul\Support\Models\CurrencyRate;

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
