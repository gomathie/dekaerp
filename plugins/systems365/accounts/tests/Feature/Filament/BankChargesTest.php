<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\PayAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\EditInvoice;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\Payment;
use Systems365\Account\Services\QuickPayment;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * Bank charges on Record payment (U41, user 2026-12-01; Zoho, QuickBooks and
 * Xero do the same): the customer paid the invoice, the bank kept a fee. The
 * invoice is settled in full, only the net reaches the bank, and the fee is
 * an expense in the same entry. Only on a payment that settles the invoice:
 * the write-off takes the whole difference.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

function bankChargesInvoice(): Move
{
    AccountHelper::bankJournal();

    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 2, priceUnit: 100);

    return AccountHelper::post($invoice);
}

function bankFeesAccount(): Account
{
    $account = AccountHelper::account('expense');
    $account->forceFill(['name' => 'Bank Fees'])->save();

    return $account;
}

it('settles the invoice in full and books the bank charges as an expense', function () {
    FilamentHelper::actingAs(['view_any_account_invoice', 'update_account_invoice', QuickPayment::PERMISSION]);

    $invoice = bankChargesInvoice();
    $fees = bankFeesAccount();

    Livewire::test(EditInvoice::class, ['record' => $invoice->id])
        ->callAction(PayAction::class, [
            'amount'                  => 200,
            'bank_charges'            => 5,
            'bank_charges_account_id' => $fees->id,
        ])
        ->assertHasNoActionErrors();

    $payment = Payment::query()->withoutGlobalScopes()->latest('id')->firstOrFail();
    $feeBalance = (float) MoveLine::withoutGlobalScopes()
        ->where('move_id', $payment->move_id)
        ->where('account_id', $fees->id)
        ->sum(DB::raw('debit - credit'));

    expect($invoice->refresh()->payment_state)->toBeIn([PaymentState::PAID, PaymentState::IN_PAYMENT])
        ->and((float) abs($invoice->amount_residual))->toBe(0.0)
        ->and((float) $payment->amount)->toBe(195.0)
        ->and(round($feeBalance, 2))->toBe(5.0)
        // The next payment starts on the account used here.
        ->and(QuickPayment::defaultBankChargeAccountId((int) $invoice->company_id))->toBe($fees->id);

    // And the next Record payment still opens: the lookup once loaded the
    // settled register, whose retrieved hook threw.
    Livewire::test(EditInvoice::class, ['record' => bankChargesInvoice()->id])
        ->mountAction(PayAction::class)
        ->assertActionMounted(PayAction::class);
});

it('refuses bank charges on a part payment, so the rest of the invoice is not written off', function () {
    $invoice = bankChargesInvoice();
    $fees = bankFeesAccount();

    expect(fn () => QuickPayment::withBankCharges($invoice, ['amount' => 100], 5, $fees->id))
        ->toThrow(ValidationException::class, __('accounts::filament/resources/invoice/actions/pay-action.bank-charges.errors.full-only', [
            'due' => money(200, $invoice->currency?->name),
        ]));
});

it('refuses an account that is not one of the company expense accounts', function () {
    $invoice = bankChargesInvoice();
    $income = AccountHelper::account('income');

    expect(fn () => QuickPayment::withBankCharges($invoice, ['amount' => 200], 5, $income->id))
        ->toThrow(ValidationException::class, __('accounts::filament/resources/invoice/actions/pay-action.bank-charges.errors.account'));
});

it('leaves a payment without bank charges as it was', function () {
    $invoice = bankChargesInvoice();

    expect(QuickPayment::withBankCharges($invoice, ['amount' => 120], 0, null))->toBe(['amount' => 120]);
});

it('starts on a bank fees account when the company has not used one yet', function () {
    $invoice = bankChargesInvoice();
    bankFeesAccount();

    $default = QuickPayment::defaultBankChargeAccountId((int) $invoice->company_id);

    expect($default)->not->toBeNull()
        ->and(strtolower((string) Account::withoutGlobalScopes()->find($default)?->name))->toContain('bank fee');
});
