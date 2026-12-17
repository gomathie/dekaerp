<?php

namespace Systems365\Account\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Enums\PaymentVerificationState;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\Payment;
use Systems365\Account\Models\PaymentMethodLine;
use Systems365\Account\Models\PaymentRegister;
use Systems365\Fleet\Models\Driver;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\Scopes\OwnershipScope;
use Systems365\Support\Services\CompanyContext;

/**
 * Cash and Mobile Money collected on a delivery (plan 11 WF-8).
 * Cash is posted into a per-driver in-transit journal. A Mobile Money
 * reference typed by the driver stays a draft until a cashier verifies it
 * (D-WF-7). Replay of the same key returns the stored payment.
 */
class DriverCollections
{
    /**
     * Shield names custom resource abilities `{affix}_{plugin}_{model}`, so
     * the cashier ability is this name, not the short form in the plan text.
     * The plugin part is the namespace segment (`Account` -> `account`), not
     * the plugin folder: the first spelling, `..._accounts_payment`, was
     * never generated, so no cashier could verify (review 2026-12-16).
     * RoleTemplateTest pins the generated name through the Cashier template.
     */
    public const VERIFY_PERMISSION = 'verify_mobile_money_account_payment';

    public function cashJournalFor(Driver $driver): Journal
    {
        $companyId = (int) $driver->company_id;
        PluginEntitlement::assertForCompany('accounts', $companyId);

        $code = 'CIT'.$driver->id;

        $existing = Journal::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('code', $code)
            ->first();

        if ($existing) {
            return $existing;
        }

        $cash = Journal::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('type', JournalType::CASH)
            ->orderBy('id')
            ->first();

        if (! $cash) {
            throw ValidationException::withMessages([
                'journal' => __('accounts::collections.errors.no-cash-journal'),
            ]);
        }

        $journal = Journal::query()->create([
            'name'               => 'Cash in transit '.$driver->name,
            'code'               => $code,
            'type'               => JournalType::CASH,
            'company_id'         => $companyId,
            'currency_id'        => $cash->currency_id,
            'default_account_id' => $this->inTransitAccountId($cash, $driver),
        ]);

        foreach (Journal::getDefaultInboundPaymentMethodLines() as $data) {
            PaymentMethodLine::query()->create(array_merge($data, ['journal_id' => $journal->id]));
        }

        foreach (Journal::getDefaultOutboundPaymentMethodLines() as $data) {
            PaymentMethodLine::query()->create(array_merge($data, ['journal_id' => $journal->id]));
        }

        return $journal->refresh();
    }

    /**
     * The driver's own in-transit account, a copy of the till's cash account
     * (same type and currency) under a new code. Sharing the till's account
     * made the handover debit and credit one account, so cash still with the
     * driver already showed as in the till, and a shortage reduced the till
     * (review 2026-12-16). An overage stays visible as a credit balance here.
     */
    protected function inTransitAccountId(Journal $cash, Driver $driver): int
    {
        $till = DB::table('accounts_accounts')->where('id', $cash->default_account_id)->first();

        if (! $till) {
            throw ValidationException::withMessages([
                'journal' => __('accounts::collections.errors.no-cash-journal'),
            ]);
        }

        $code = $till->code.'-CIT'.$driver->id;

        $existing = DB::table('accounts_accounts')
            ->join('accounts_account_companies', 'accounts_account_companies.account_id', '=', 'accounts_accounts.id')
            ->where('accounts_account_companies.company_id', $driver->company_id)
            ->where('accounts_accounts.code', $code)
            ->value('accounts_accounts.id');

        if ($existing) {
            return (int) $existing;
        }

        $row = (array) $till;
        unset($row['id']);
        $row['name'] = 'Cash in transit '.$driver->name;
        $row['code'] = $code;
        $row['created_at'] = now();
        $row['updated_at'] = now();

        $accountId = DB::table('accounts_accounts')->insertGetId($row);

        DB::table('accounts_account_companies')->insert([
            'account_id' => $accountId,
            'company_id' => $driver->company_id,
        ]);

        return (int) $accountId;
    }

    public function collectCash(Move $invoice, Driver $driver, float $amount, string $idempotencyKey): Payment
    {
        $this->guardInvoice($invoice);
        $this->assertSameCompany((int) $invoice->company_id, (int) $driver->company_id);

        $existing = $this->existing($invoice->company_id, $idempotencyKey);

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($invoice, $driver, $amount, $idempotencyKey): Payment {
            $again = $this->existing((int) $invoice->company_id, $idempotencyKey, true);

            if ($again) {
                return $again;
            }

            $journal = $this->cashJournalFor($driver);
            $payment = $this->postAgainstInvoice($invoice, $journal, $amount);

            $payment->forceFill([
                'idempotency_key'    => $idempotencyKey,
                'verification_state' => PaymentVerificationState::VERIFIED,
                'verified_by_id'     => Auth::id(),
                'verified_at'        => now(),
            ])->save();

            return $payment->refresh();
        });
    }

    public function collectPendingMomo(Move $invoice, float $amount, string $reference, string $idempotencyKey): Payment
    {
        $this->guardInvoice($invoice);

        $reference = trim($reference);

        if ($reference === '') {
            throw ValidationException::withMessages([
                'memo' => __('accounts::collections.errors.reference-required'),
            ]);
        }

        $existing = $this->existing($invoice->company_id, $idempotencyKey);

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($invoice, $amount, $reference, $idempotencyKey): Payment {
            $again = $this->existing((int) $invoice->company_id, $idempotencyKey, true);

            if ($again) {
                return $again;
            }

            $journal = $this->momoJournal((int) $invoice->company_id);

            // Draft only: a typed reference does not reduce the receivable
            // until a cashier verifies it (D-WF-7).
            $payment = Payment::query()->create([
                'journal_id'             => $journal->id,
                'company_id'             => $invoice->company_id,
                'partner_id'             => $invoice->partner_id,
                'currency_id'            => $invoice->currency_id,
                'payment_type'           => PaymentType::RECEIVE,
                'partner_type'           => 'customer',
                'amount'                 => $amount,
                'date'                   => now()->toDateString(),
                'memo'                   => $reference,
                'state'                  => PaymentStatus::DRAFT,
                'payment_method_line_id' => $journal->inboundPaymentMethodLines()->value('id'),
            ]);

            $payment->forceFill([
                'verification_state' => PaymentVerificationState::PENDING,
                'idempotency_key'    => $idempotencyKey,
                'pending_move_id'    => $invoice->id,
            ])->save();

            return $payment->refresh();
        });
    }

    public function verifyMomo(Payment $payment): Payment
    {
        PluginEntitlement::assertForCompany('accounts', (int) $payment->company_id);

        if (! app(CompanyContext::class)->mayWriteTo((int) $payment->company_id)) {
            throw ValidationException::withMessages([
                'company' => __('accounts::collections.errors.other-company'),
            ]);
        }

        $user = Auth::guard('web')->user();

        if (! $user?->can(self::VERIFY_PERMISSION)) {
            throw new AuthorizationException(__('accounts::collections.errors.not-allowed'));
        }

        return DB::transaction(function () use ($payment, $user): Payment {
            $locked = Payment::withoutGlobalScopes()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->verification_state === PaymentVerificationState::VERIFIED) {
                // A second press on the pending row: hand back the payment
                // that verification posted, not the cancelled draft.
                return Payment::withoutGlobalScopes()
                    ->where('company_id', $locked->company_id)
                    ->where('memo', $locked->memo)
                    ->where('verification_state', PaymentVerificationState::VERIFIED)
                    ->where('state', '!=', PaymentStatus::CANCELED)
                    ->first() ?? $locked;
            }

            if ($locked->verification_state !== PaymentVerificationState::PENDING) {
                throw ValidationException::withMessages([
                    'payment' => __('accounts::collections.errors.not-pending'),
                ]);
            }

            $taken = Payment::withoutGlobalScopes()
                ->where('company_id', $locked->company_id)
                ->where('memo', $locked->memo)
                ->where('verification_state', PaymentVerificationState::VERIFIED)
                ->where('state', '!=', PaymentStatus::CANCELED)
                ->whereKeyNot($locked->id)
                ->exists();

            if ($taken) {
                throw ValidationException::withMessages([
                    'memo' => __('accounts::collections.errors.reference-used'),
                ]);
            }

            $invoice = Move::withoutGlobalScopes()->find($locked->pending_move_id);

            if (! $invoice || (int) $invoice->company_id !== (int) $locked->company_id) {
                throw ValidationException::withMessages([
                    'invoice' => __('accounts::collections.errors.invoice-missing'),
                ]);
            }

            // The pending row gives up its key and leaves the pending state
            // before the posted payment takes them: the key is unique per
            // company, and a cancelled row still reading "pending" kept the
            // Verify button and counted in the pending total (review
            // 2026-12-16).
            $key = $locked->idempotency_key;

            $locked->forceFill([
                'state'              => PaymentStatus::CANCELED,
                'idempotency_key'    => null,
                'verification_state' => PaymentVerificationState::VERIFIED,
                'verified_by_id'     => $user->id,
                'verified_at'        => now(),
            ])->save();

            $posted = $this->postAgainstInvoice($invoice, $locked->journal, (float) $locked->amount);

            $posted->forceFill([
                'memo'               => $locked->memo,
                'idempotency_key'    => $key,
                'verification_state' => PaymentVerificationState::VERIFIED,
                'verified_by_id'     => $user->id,
                'verified_at'        => now(),
                'pending_move_id'    => $invoice->id,
            ])->save();

            return $posted->refresh();
        });
    }

    /**
     * Posts one payment against the invoice and returns that payment. The
     * invoice row is locked first, so two collections for the same invoice
     * run one after another, and the payment is found by what this call made
     * (new id, journal, customer, amount), never as "the latest in the
     * journal": another cashier's payment posted at the same moment would
     * otherwise take this key and verification (review 2026-12-16).
     */
    protected function postAgainstInvoice(Move $invoice, Journal $journal, float $amount): Payment
    {
        // Both callers have checked the actor first. Reconciliation reads the
        // invoice through relations (PartialReconcile's move date), which
        // "own records" visibility hid from a cashier who is not the
        // invoice's owner; the company scope still applies (review
        // 2026-12-17).
        return OwnershipScope::suspendedWhile(fn (): Payment => $this->postPayment($invoice, $journal, $amount));
    }

    private function postPayment(Move $invoice, Journal $journal, float $amount): Payment
    {
        Move::withoutGlobalScopes()->whereKey($invoice->id)->lockForUpdate()->first();

        $before = (int) Payment::withoutGlobalScopes()->max('id');

        $invoice = $invoice->refresh();

        // Lines are read past the scopes and handed their invoice: the cashier
        // verifying is often not the invoice's owner, and with "own records"
        // visibility OwnershipScope hid the invoice, so each line's `move`
        // read as null and the payment crashed. Who may verify is already
        // checked above (permission, membership, module).
        $lines = MoveLine::withoutGlobalScopes()
            ->where('move_id', $invoice->id)
            ->get()
            ->each(fn (MoveLine $line) => $line->setRelation('move', $invoice));

        $register = new PaymentRegister;
        $register->lines = $lines;
        $register->company = $invoice->company;
        $register->currency = $invoice->currency;
        $register->currency_id = $invoice->currency_id;
        $register->payment_type = PaymentType::RECEIVE;
        $register->computeBatches();
        $register->computeAvailableJournalIds();
        $register->journal_id = $journal->id;
        $register->journal = $journal;
        $register->computePaymentMethodLineId();

        $registerLines = $lines
            ->filter(fn (MoveLine $line): bool => $line->display_type === DisplayType::PAYMENT_TERM && ! $line->reconciled)
            ->values();
        $lineIds = $registerLines->pluck('id')->all();

        $paymentRegister = PaymentRegister::query()->create([
            'currency_id'                 => $invoice->currency_id,
            'journal_id'                  => $journal->id,
            'payment_method_line_id'      => $register->payment_method_line_id,
            'company_id'                  => $invoice->company_id,
            'partner_id'                  => $invoice->partner_id,
            'payment_type'                => PaymentType::RECEIVE,
            'partner_type'                => 'customer',
            'payment_date'                => now()->toDateString(),
            'amount'                      => $amount,
            'installments_mode'           => 'full',
            'payment_difference_handling' => 'open',
            'communication'               => $invoice->name,
        ]);

        $paymentRegister->lines()->sync($lineIds);
        // Without events: refresh() fires `retrieved`, which recomputes the
        // batches from a scoped read of the lines, and for a cashier who does
        // not own the invoice each line's move was null again. The lines are
        // set by hand on the next line, and the `retrieved` computations run
        // here on those lines instead.
        PaymentRegister::withoutEvents(fn () => $paymentRegister->refresh());
        $paymentRegister->setRelation('lines', $registerLines);
        $paymentRegister->computeBatches();
        $paymentRegister->computeIsSingleBatch();
        $paymentRegister->computeWriteoffIsExchangeAccount();
        $paymentRegister->computeAvailableJournalIds();
        $paymentRegister->computeShowRequirePartnerBank();
        // Marked as stored, as refresh() does for the hook's values: they are
        // not columns, and saving them failed.
        $paymentRegister->syncOriginal();
        $paymentRegister->computeFromLines();
        $paymentRegister->save();

        AccountFacade::createPayments($paymentRegister);

        $made = Payment::withoutGlobalScopes()
            ->where('id', '>', $before)
            ->where('company_id', $invoice->company_id)
            ->where('journal_id', $journal->id)
            ->where('partner_id', $invoice->partner_id)
            ->get()
            ->filter(fn (Payment $payment): bool => abs((float) $payment->amount - $amount) < 0.005);

        if ($made->count() !== 1) {
            throw ValidationException::withMessages([
                'payment' => __('accounts::collections.errors.payment-not-found'),
            ]);
        }

        return $made->first();
    }

    protected function momoJournal(int $companyId): Journal
    {
        $journal = Journal::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('code', PaymentWaysProvisioner::MOBILE_MONEY_CODE)
            ->first();

        if (! $journal) {
            throw ValidationException::withMessages([
                'journal' => __('accounts::collections.errors.no-momo-journal'),
            ]);
        }

        return $journal;
    }

    protected function existing(int $companyId, string $key, bool $lock = false): ?Payment
    {
        $query = Payment::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('idempotency_key', $key);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    protected function guardInvoice(Move $invoice): void
    {
        PluginEntitlement::assertForCompany('accounts', (int) $invoice->company_id);

        if (! app(CompanyContext::class)->mayWriteTo((int) $invoice->company_id)) {
            throw ValidationException::withMessages([
                'company' => __('accounts::collections.errors.other-company'),
            ]);
        }
    }

    protected function assertSameCompany(int $left, int $right): void
    {
        if ($left !== $right) {
            throw ValidationException::withMessages([
                'company' => __('accounts::collections.errors.other-company'),
            ]);
        }
    }
}
