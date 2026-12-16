<?php

namespace Systems365\Account\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Enums\PaymentVerificationState;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\Payment;
use Systems365\Account\Models\PaymentMethodLine;
use Systems365\Account\Models\PaymentRegister;
use Systems365\Account\Services\PaymentWaysProvisioner;
use Systems365\Fleet\Models\Driver;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Services\CompanyContext;

/**
 * Cash and Mobile Money collected on a delivery (plan 13 WF-8).
 * Cash is posted into a per-driver in-transit journal. A Mobile Money
 * reference typed by the driver stays a draft until a cashier verifies it
 * (D-WF-7). Replay of the same key returns the stored payment.
 */
class DriverCollections
{
    /**
     * Shield names custom resource abilities `{affix}_{plugin}_{model}`, so
     * the cashier ability is this name, not the short form in the plan text.
     */
    public const VERIFY_PERMISSION = 'verify_mobile_money_accounts_payment';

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
            'default_account_id' => $cash->default_account_id,
        ]);

        foreach (Journal::getDefaultInboundPaymentMethodLines() as $data) {
            PaymentMethodLine::query()->create(array_merge($data, ['journal_id' => $journal->id]));
        }

        foreach (Journal::getDefaultOutboundPaymentMethodLines() as $data) {
            PaymentMethodLine::query()->create(array_merge($data, ['journal_id' => $journal->id]));
        }

        return $journal->refresh();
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
            $this->postAgainstInvoice($invoice, $journal, $amount);

            $payment = Payment::withoutGlobalScopes()
                ->where('company_id', $invoice->company_id)
                ->where('journal_id', $journal->id)
                ->latest('id')
                ->firstOrFail();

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
                'journal_id'         => $journal->id,
                'company_id'         => $invoice->company_id,
                'partner_id'         => $invoice->partner_id,
                'currency_id'        => $invoice->currency_id,
                'payment_type'       => PaymentType::RECEIVE,
                'partner_type'       => 'customer',
                'amount'             => $amount,
                'date'               => now()->toDateString(),
                'memo'               => $reference,
                'state'              => PaymentStatus::DRAFT,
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
                return $locked;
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

            $this->postAgainstInvoice($invoice, $locked->journal, (float) $locked->amount);

            $posted = Payment::withoutGlobalScopes()
                ->where('company_id', $locked->company_id)
                ->where('journal_id', $locked->journal_id)
                ->latest('id')
                ->firstOrFail();

            $posted->forceFill([
                'memo'               => $locked->memo,
                'idempotency_key'    => $locked->idempotency_key,
                'verification_state' => PaymentVerificationState::VERIFIED,
                'verified_by_id'     => $user->id,
                'verified_at'        => now(),
                'pending_move_id'    => $invoice->id,
            ])->save();

            $locked->forceFill([
                'state' => PaymentStatus::CANCELED,
            ])->save();

            return $posted->refresh();
        });
    }

    protected function postAgainstInvoice(Move $invoice, Journal $journal, float $amount): void
    {
        $invoice = $invoice->refresh();
        $register = new PaymentRegister;
        $register->lines = $invoice->lines;
        $register->company = $invoice->company;
        $register->currency = $invoice->currency;
        $register->currency_id = $invoice->currency_id;
        $register->payment_type = PaymentType::RECEIVE;
        $register->computeBatches();
        $register->computeAvailableJournalIds();
        $register->journal_id = $journal->id;
        $register->journal = $journal;
        $register->computePaymentMethodLineId();

        $lineIds = $invoice->paymentTermLines
            ->filter(fn ($line) => ! $line->reconciled)
            ->pluck('id')
            ->all();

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
        $paymentRegister->refresh();
        $paymentRegister->computeFromLines();
        $paymentRegister->save();

        AccountFacade::createPayments($paymentRegister);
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
