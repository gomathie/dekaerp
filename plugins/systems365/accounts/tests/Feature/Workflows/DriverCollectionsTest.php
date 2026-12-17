<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Enums\PaymentVerificationState;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Payment;
use Systems365\Account\Services\CashHandoverService;
use Systems365\Account\Services\DriverCollections;
use Systems365\Account\Services\PaymentWaysProvisioner;
use Systems365\Fleet\Models\Driver;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * Delivery collections (plan 13 WF-8). Pending Mobile Money stays a draft
 * and does not reduce the receivable. Only a cashier with
 * verify_mobile_money_account_payment can verify. The same reference
 * cannot be verified twice. A shortage is the driver's.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    TestBootstrapHelper::ensurePluginInstalled('fleet');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');
    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

function collectionsInvoice(): \Systems365\Account\Models\Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), 1, 60);

    return AccountFacade::confirmMove($invoice->refresh());
}

it('keeps a typed Mobile Money reference as a draft that does not settle the invoice', function (): void {
    AccountHelper::actingAsAdmin();
    app(PaymentWaysProvisioner::class)->provision(AccountHelper::company());
    $invoice = collectionsInvoice();
    $due = (float) $invoice->amount_residual;

    $payment = app(DriverCollections::class)->collectPendingMomo($invoice, 60, 'MM-PENDING-1', 'momo-key-1');

    expect($payment->state)->toBe(PaymentStatus::DRAFT)
        ->and($payment->verification_state)->toBe(PaymentVerificationState::PENDING)
        ->and((float) $invoice->refresh()->amount_residual)->toBe($due);
});

it('refuses to verify Mobile Money without the cashier ability', function (): void {
    $company = AccountHelper::company();
    CompanyHelper::actingAsCompanyUser($company, ['view_any_account_payment']);
    app(PaymentWaysProvisioner::class)->provision($company);
    $invoice = collectionsInvoice();
    $payment = app(DriverCollections::class)->collectPendingMomo($invoice, 60, 'MM-PENDING-2', 'momo-key-2');

    expect(fn () => app(DriverCollections::class)->verifyMomo($payment))
        ->toThrow(AuthorizationException::class);
});

it('verifies a pending Mobile Money payment once', function (): void {
    $company = AccountHelper::company();
    CompanyHelper::actingAsCompanyUser($company, [DriverCollections::VERIFY_PERMISSION]);
    app(PaymentWaysProvisioner::class)->provision($company);
    $invoice = collectionsInvoice();
    $payment = app(DriverCollections::class)->collectPendingMomo($invoice, 60, 'MM-VERIFY-1', 'momo-key-3');

    $verified = app(DriverCollections::class)->verifyMomo($payment);

    // Review 2026-12-16: the key is unique per company, so the pending row
    // gives it up, and it no longer reads as pending once verified.
    expect($verified->verification_state)->toBe(PaymentVerificationState::VERIFIED)
        ->and($verified->verified_by_id)->not->toBeNull()
        ->and($verified->idempotency_key)->toBe('momo-key-3')
        ->and($verified->id)->not->toBe($payment->id)
        ->and($payment->refresh()->state)->toBe(PaymentStatus::CANCELED)
        ->and($payment->idempotency_key)->toBeNull()
        ->and($payment->isPendingVerification())->toBeFalse()
        ->and((float) $invoice->refresh()->amount_residual)->toBeLessThan((float) $invoice->amount_total)
        ->and(app(DriverCollections::class)->verifyMomo($payment)->id)->toBe($verified->id);

    $again = app(DriverCollections::class)->collectPendingMomo($invoice, 60, 'MM-VERIFY-1', 'momo-key-4');

    expect(fn () => app(DriverCollections::class)->verifyMomo($again))
        ->toThrow(ValidationException::class, __('accounts::collections.errors.reference-used'));
});

it('refuses to confirm a pending Mobile Money payment', function (): void {
    AccountHelper::actingAsAdmin();
    app(PaymentWaysProvisioner::class)->provision(AccountHelper::company());
    $invoice = collectionsInvoice();
    $payment = app(DriverCollections::class)->collectPendingMomo($invoice, 60, 'MM-PENDING-3', 'momo-key-5');

    expect(fn () => AccountFacade::postPayment($payment))
        ->toThrow(Exception::class, __('accounts::collections.errors.pending-not-posted'));
});

it('posts a driver shortage without changing the customer invoice', function (): void {
    AccountHelper::actingAsAdmin();
    TestBootstrapHelper::ensurePluginInstalled('fleet');
    $company = AccountHelper::company();
    $driver = Driver::factory()->create(['company_id' => $company->id, 'is_active' => true]);
    $invoice = collectionsInvoice();
    $due = (float) $invoice->amount_residual;

    $handover = app(CashHandoverService::class)->handOver($driver, 120, 110, 'hand-1');

    expect((float) $handover->difference)->toBe(10.0)
        ->and($handover->shortage_move_id)->not->toBeNull()
        ->and((float) $invoice->refresh()->amount_residual)->toBe($due);
});

it('keeps driver cash on its own in-transit account, not the till account', function (): void {
    // Review 2026-12-16: the in-transit journal shared the till's account,
    // so the handover debited and credited one account and a shortage
    // reduced the till.
    AccountHelper::actingAsAdmin();
    $company = AccountHelper::company();
    $driver = Driver::factory()->create(['company_id' => $company->id, 'is_active' => true]);

    $transit = app(DriverCollections::class)->cashJournalFor($driver);
    $till = \Systems365\Account\Models\Journal::withoutGlobalScopes()
        ->where('company_id', $company->id)
        ->where('type', \Systems365\Account\Enums\JournalType::CASH)
        ->where('code', '!=', $transit->code)
        ->orderBy('id')
        ->firstOrFail();

    expect($transit->default_account_id)->not->toBe($till->default_account_id)
        ->and(app(DriverCollections::class)->cashJournalFor($driver)->id)->toBe($transit->id);
});
