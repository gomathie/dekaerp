<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Models\Payment;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-038 (upstream #1794): a confirmed or paid payment could be deleted. Its
 * journal entry and reconciliation stayed, so the invoice stayed paid with
 * no payment behind it. Only a draft payment may now be deleted
 * (`Payment::isDeletable()`), in the policies and in the model's deleting
 * hook, which a Super Admin cannot skip.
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

/**
 * Helpers in a Pest file are global functions: a name another test file
 * already declares (paidInvoicePayment did) stops the whole suite from loading.
 */
function paymentDeletePaidPayment(): Payment
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner());
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 100);
    AccountHelper::post($invoice);
    AccountHelper::pay($invoice);

    return Payment::withoutGlobalScopes()->latest('id')->firstOrFail();
}

/**
 * Payment has no factory: a draft is a copy of a real payment with no journal
 * entry and no number, as one looks before it is confirmed.
 */
function paymentDeleteDraftPayment(): Payment
{
    $draft = paymentDeletePaidPayment()->replicate();
    $draft->forceFill(['state' => PaymentStatus::DRAFT, 'move_id' => null, 'name' => null])->saveQuietly();

    return $draft;
}

it('refuses to delete a payment that is not a draft, even for a super admin', function () {
    $payment = paymentDeletePaidPayment();

    expect($payment->state)->not->toBe(PaymentStatus::DRAFT);

    expect(fn () => $payment->delete())
        ->toThrow(ValidationException::class, __('accounts::models/payment.delete-refused'));

    expect(Payment::withoutGlobalScopes()->whereKey($payment->id)->exists())->toBeTrue();
});

it('still deletes a draft payment', function () {
    $payment = paymentDeleteDraftPayment();

    expect($payment->refresh()->state)->toBe(PaymentStatus::DRAFT)
        ->and($payment->isDeletable())->toBeTrue();

    $payment->delete();

    expect(Payment::withoutGlobalScopes()->whereKey($payment->id)->exists())->toBeFalse();
});

it('lets the delete permission cover drafts only', function () {
    $paid = paymentDeletePaidPayment();
    $draft = paymentDeleteDraftPayment();

    $user = SecurityHelper::authenticateWithPermissions(['delete_account_payment']);

    expect($user->can('delete', $draft->refresh()))->toBeTrue()
        ->and($user->can('delete', $paid))->toBeFalse();
});

it('saves a payment again that never had a payment method line', function () {
    // MERU #8, 2027-01-02: payments made before their journal had payment
    // methods had no line, and bank matching re-saved them into
    // "Attempt to read property payment_method_id on null".
    $payment = paymentDeletePaidPayment();
    $payment->forceFill(['payment_method_line_id' => null, 'payment_method_id' => null])->saveQuietly();

    $payment->refresh()->forceFill(['memo' => 'matched'])->save();

    expect($payment->refresh()->payment_method_line_id)->not->toBeNull()
        ->and($payment->payment_method_id)->not->toBeNull();
});
