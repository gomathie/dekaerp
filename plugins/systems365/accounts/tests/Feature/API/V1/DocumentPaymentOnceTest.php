<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\Payment;
use Systems365\Account\Services\QuickPayment;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Enums\PermissionType;
use Systems365\Support\Services\IdempotentWrites;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../Helpers/AccountHelper.php';

/**
 * A phone that loses the answer sends the payment again with the same
 * `Idempotency-Key` (2026-12-20). The `pay` endpoints ignored the key, so a
 * repeated part payment was booked twice.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    PluginAccess::flush();
    URL::resolveMissingNamedRoutesUsing(fn () => '#');
    AccountHelper::actingAsAdmin();

    $this->company = AccountHelper::company();
    $this->bank = AccountHelper::bankJournal();
});

function documentToPay(MoveType $type, float $price = 200): Move
{
    $isSale = in_array($type, [MoveType::OUT_INVOICE, MoveType::OUT_REFUND], true);

    $move = AccountHelper::invoice($type, AccountHelper::partner(), overrides: [
        'currency_id' => test()->company->currency_id,
    ]);

    AccountHelper::productLine($move, AccountHelper::account($isSale ? 'income' : 'expense'), qty: 1, priceUnit: $price);

    return AccountHelper::post($move)->refresh();
}

function cashierFor(string $permission): void
{
    CompanyHelper::actingAsCompanyUser(test()->company, ["view_{$permission}", "update_{$permission}", 'create_invoice_payment'])
        ->forceFill(['resource_permission' => PermissionType::GLOBAL])
        ->saveQuietly();
}

function payOverApi(string $document, Move $move, float $amount, ?string $key): TestResponse
{
    /** @var Journal $bank */
    $bank = test()->bank;

    return test()->withHeaders(array_filter([
        'X-Company-Id'    => (string) test()->company->id,
        'Idempotency-Key' => $key,
    ]))->postJson(route("admin.api.v1.accounts.{$document}.pay", $move->id), [
        'journal_id' => $bank->id,
        'amount'     => $amount,
    ]);
}

function paymentsOf(Move $move): int
{
    return Payment::withoutGlobalScopes()->where('partner_id', $move->partner_id)->count();
}

it('records a part payment once when the same request is sent twice', function (string $document, MoveType $type, string $permission): void {
    $move = documentToPay($type);
    cashierFor($permission);

    $first = payOverApi($document, $move, 50, 'lost-answer')->assertOk();
    $second = payOverApi($document, $move, 50, 'lost-answer')->assertOk();

    expect(paymentsOf($move))->toBe(1)
        ->and($second->json('data.id'))->toBe($first->json('data.id'))
        ->and(QuickPayment::openAmount($move->refresh()))->toEqualWithDelta(150.0, 0.001);
})->with([
    'invoice'     => ['invoices', MoveType::OUT_INVOICE, 'account_invoice'],
    'bill'        => ['bills', MoveType::IN_INVOICE, 'account_bill'],
    // The API judges credit notes by the refund permission: both are Refund models.
    'credit note' => ['credit-notes', MoveType::OUT_REFUND, 'account_refund'],
    'refund'      => ['refunds', MoveType::IN_REFUND, 'account_refund'],
]);

it('answers a repeated full payment with the paid invoice, not a refusal', function (): void {
    $invoice = documentToPay(MoveType::OUT_INVOICE);
    cashierFor('account_invoice');

    payOverApi('invoices', $invoice, 200, 'full')->assertOk();
    payOverApi('invoices', $invoice, 200, 'full')->assertOk();

    expect(paymentsOf($invoice))->toBe(1)
        ->and($invoice->refresh()->payment_state)->not->toBe(PaymentState::NOT_PAID);

    payOverApi('invoices', $invoice, 200, 'another-key')->assertUnprocessable();

    expect(paymentsOf($invoice))->toBe(1);
});

it('refuses the same key with another amount and records two payments sent with two keys', function (): void {
    $invoice = documentToPay(MoveType::OUT_INVOICE);
    cashierFor('account_invoice');

    payOverApi('invoices', $invoice, 50, 'a')->assertOk();
    payOverApi('invoices', $invoice, 60, 'a')->assertConflict();

    expect(paymentsOf($invoice))->toBe(1);

    payOverApi('invoices', $invoice, 50, 'b')->assertOk();

    expect(paymentsOf($invoice))->toBe(2)
        ->and(QuickPayment::openAmount($invoice->refresh()))->toEqualWithDelta(100.0, 0.001);
});

it('keeps no key for a refused payment', function (): void {
    $draft = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner(), overrides: [
        'currency_id' => $this->company->currency_id,
    ]);
    cashierFor('account_invoice');

    payOverApi('invoices', $draft, 50, 'refused')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Only posted invoices with pending payment can be paid.');

    expect(DB::table(IdempotentWrites::TABLE)->where('idempotency_key', 'refused')->exists())->toBeFalse();
});
