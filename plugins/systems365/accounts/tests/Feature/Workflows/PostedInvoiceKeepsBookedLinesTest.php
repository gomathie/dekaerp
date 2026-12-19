<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\AmountType;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Enums\TaxIncludeOverride;
use Systems365\Account\Enums\TypeTaxUse;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Services\MoveWorkflow;
use Systems365\Account\Services\Reconciler;
use Systems365\Account\Settings\TaxesSettings;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-044e review (2026-12-18): a tax on "Default" now follows the company's
 * Tax included setting. Unlinking a payment, reversing (which recomputes the
 * original), marking checked and issuing a credit note all recompute a posted
 * invoice, so an invoice booked under the old reading (110 + 10% = 121) would
 * have been rebooked as 110 with nobody asking. A posted invoice keeps the
 * lines it was booked with (`MoveCalculator::keepsBookedLines()`); only what is
 * still owed follows the payments.
 *
 * The old booking is made by posting while the company setting is "excluded"
 * (Default then reads excluded, as the old code did) and switching the
 * setting to "included" afterwards.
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

function setCompanyPriceInclude(TaxIncludeOverride $value): void
{
    $settings = app(TaxesSettings::class);
    $settings->account_price_include = $value;
    $settings->save();
}

function invoiceBookedBeforeTheChange(): Move
{
    setCompanyPriceInclude(TaxIncludeOverride::TAX_EXCLUDED);

    $tax = AccountHelper::taxWithAccounts(10, AmountType::PERCENT, TypeTaxUse::SALE, TaxIncludeOverride::DEFAULT);

    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner());
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 110, taxes: [$tax]);
    AccountHelper::post($invoice);

    expect((float) $invoice->refresh()->amount_total)->toBe(121.0);

    setCompanyPriceInclude(TaxIncludeOverride::TAX_INCLUDED);

    return $invoice->refresh();
}

/**
 * @return array<int, array{0: float, 1: float, 2: float, 3: float}>
 */
function bookedAmounts(Move $invoice): array
{
    return MoveLine::withoutGlobalScopes()
        ->where('move_id', $invoice->id)
        ->orderBy('id')
        ->get()
        ->mapWithKeys(fn (MoveLine $line) => [$line->id => [
            round((float) $line->debit, 2),
            round((float) $line->credit, 2),
            round((float) $line->balance, 2),
            round((float) $line->amount_currency, 2),
        ]])
        ->all();
}

it('keeps a posted invoice as booked when its payment is unlinked', function () {
    $invoice = invoiceBookedBeforeTheChange();
    AccountHelper::pay($invoice);

    $before = bookedAmounts($invoice->refresh());

    $partial = $invoice->lines
        ->flatMap(fn (MoveLine $line) => $line->matchedDebits->merge($line->matchedCredits))
        ->first();

    app(Reconciler::class)->unReconcile($partial);

    $invoice->refresh();

    expect(bookedAmounts($invoice))->toBe($before)
        ->and((float) $invoice->amount_total)->toBe(121.0)
        ->and((float) $invoice->amount_residual)->toBe(121.0)
        ->and($invoice->payment_state)->toBe(PaymentState::NOT_PAID);
});

it('keeps a posted invoice as booked when it is recomputed for a reversal', function () {
    $invoice = invoiceBookedBeforeTheChange();
    $before = bookedAmounts($invoice);

    AccountFacade::computeAccountMove($invoice);

    expect(bookedAmounts($invoice->refresh()))->toBe($before)
        ->and((float) $invoice->amount_total)->toBe(121.0);
});

it('keeps a posted invoice as booked when it is marked checked', function () {
    $invoice = invoiceBookedBeforeTheChange();
    $before = bookedAmounts($invoice);

    app(MoveWorkflow::class)->markChecked($invoice);

    expect(bookedAmounts($invoice->refresh()))->toBe($before)
        ->and((float) $invoice->amount_total)->toBe(121.0)
        ->and((bool) $invoice->checked)->toBeTrue();
});
