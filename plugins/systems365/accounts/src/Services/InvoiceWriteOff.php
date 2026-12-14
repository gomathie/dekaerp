<?php

namespace Systems365\Account\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\CompanySetting;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Services\CompanyContext;

/**
 * IZ-6 (invoice parity plan, Zoho's "Write off"): close what is left on a posted
 * customer invoice against the expense account the company chose for
 * write-offs (bad debts), with a reason.
 *
 * It posts an entry in the company's general journal (debit the chosen
 * account, credit the customer's receivable) through `ExpenseEntry`, the
 * one builder of a two-sided entry, and reconciles that credit with the
 * invoice, the path payments use. Residuals are never edited by hand.
 *
 * The amount is read here, under a row lock, never from the form: a second
 * click or a stale page would write off twice. The period lock applies
 * through Move's own hooks; the read-only guard through the model events.
 * Who may do it is `QuickPayment::mayDecideMoneyFor()`, the same rule as
 * refunding unused credit, repeated here because Gate::before skips
 * policies and a Livewire call can be forged.
 */
class InvoiceWriteOff
{
    public const LANG = 'accounts::filament/resources/invoice/actions/write-off';

    public const REASON_MAX = 255;

    public static function mayWriteOff(Move $invoice): bool
    {
        $companyId = (int) $invoice->company_id;

        return $invoice->move_type === MoveType::OUT_INVOICE
            && $invoice->state === MoveState::POSTED
            && in_array($invoice->payment_state, [PaymentState::NOT_PAID, PaymentState::PARTIAL], true)
            && app(CompanyContext::class)->mayWriteTo($companyId)
            && PluginEntitlement::enabledForCompany('accounts', $companyId)
            && QuickPayment::mayDecideMoneyFor($companyId);
    }

    /**
     * The account this company writes off to: chosen once by a company
     * administrator on the company page (invoice parity plan IZ-D3, user 2026-12-11),
     * never in the dialog, so every write-off of a company lands on the same
     * account. Null when none is set, or when the stored one is no longer one
     * of the company's own active expense accounts (deprecated, re-typed).
     */
    public static function accountIdFor(int $companyId): ?int
    {
        $accountId = CompanySetting::forCompany($companyId)->write_off_account_id;

        return $accountId && array_key_exists($accountId, QuickPayment::expenseAccounts($companyId))
            ? (int) $accountId
            : null;
    }

    public function writeOff(Move $invoice, string $reason, ?string $date = null): Move
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __(self::LANG.'.reason-required')]);
        }

        if (mb_strlen($reason) > self::REASON_MAX) {
            throw ValidationException::withMessages(['reason' => __(self::LANG.'.reason-too-long', ['max' => self::REASON_MAX])]);
        }

        if (! static::mayWriteOff($invoice)) {
            throw ValidationException::withMessages(['invoice' => __(self::LANG.'.refused')]);
        }

        $companyId = (int) $invoice->company_id;

        // Only the company's own chosen expense account (accountIdFor()):
        // another company's account, or a bank or receivable account, would
        // move money, not write it off. No account set: refuse, never guess.
        $accountId = static::accountIdFor($companyId);

        if ($accountId === null) {
            throw ValidationException::withMessages(['invoice' => __(self::LANG.'.no-account')]);
        }

        $journalId = Journal::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('type', JournalType::GENERAL)
            ->orderBy('id')
            ->value('id');

        if (! $journalId) {
            throw ValidationException::withMessages(['invoice' => __(self::LANG.'.no-journal')]);
        }

        return DB::transaction(function () use ($invoice, $accountId, $reason, $date, $companyId, $journalId): Move {
            $locked = Move::withoutGlobalScopes()->whereKey($invoice->getKey())->lockForUpdate()->first();

            if (! $locked || ! static::mayWriteOff($locked)) {
                throw ValidationException::withMessages(['invoice' => __(self::LANG.'.refused')]);
            }

            $open = MoveLine::withoutGlobalScopes()
                ->where('move_id', $locked->getKey())
                ->where('display_type', DisplayType::PAYMENT_TERM)
                ->where('reconciled', false)
                ->get();

            $amount = round((float) $open->sum('amount_residual'), 2);
            $amountCurrency = round((float) $open->sum('amount_residual_currency'), 2);
            $receivableId = (int) $open->first()?->account_id;

            if ($amount <= 0 || $receivableId < 1 || $open->pluck('account_id')->unique()->count() !== 1) {
                throw ValidationException::withMessages(['invoice' => __(self::LANG.'.nothing-due')]);
            }

            $label = __(self::LANG.'.entry-label', ['number' => (string) $locked->name]);
            $partnerId = $locked->commercial_partner_id ?: $locked->partner_id;

            $entry = app(ExpenseEntry::class)->post(
                companyId: $companyId,
                currencyId: (int) $locked->currency_id,
                journalId: (int) $journalId,
                date: $date ?: today()->toDateString(),
                lines: [['account_id' => $accountId, 'amount' => $amount, 'amount_currency' => $amountCurrency, 'name' => $label]],
                paidFromAccountId: $receivableId,
                paidFromLabel: $label,
                partnerId: $partnerId ? (int) $partnerId : null,
                reference: (string) $locked->name,
                narration: $reason,
                creatorId: Auth::id(),
            );

            $credit = MoveLine::withoutGlobalScopes()
                ->where('move_id', $entry->getKey())
                ->where('account_id', $receivableId)
                ->where('reconciled', false)
                ->get();

            AccountFacade::reconcile($open->merge($credit));

            $locked->refresh();

            // The whole balance or nothing: a part write-off left behind
            // would be a second, silent decision nobody took.
            if (! in_array($locked->payment_state, [PaymentState::PAID, PaymentState::IN_PAYMENT], true)) {
                throw ValidationException::withMessages(['invoice' => __(self::LANG.'.not-settled')]);
            }

            $locked->addMessage(['type' => 'note', 'body' => e(__(self::LANG.'.history', [
                'name'   => (string) Auth::user()?->name,
                'amount' => money($amountCurrency, $locked->currency?->name),
                'reason' => $reason,
            ]))]);

            return $entry;
        });
    }
}
