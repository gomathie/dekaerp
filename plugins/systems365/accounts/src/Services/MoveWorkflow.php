<?php

namespace Systems365\Account\Services;

use Exception;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Events\MoveCancelled;
use Systems365\Account\Events\MoveConfirmed;
use Systems365\Account\Events\MoveDrafted;
use Systems365\Account\Events\MoveReversed;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\PreviewAction;
use Systems365\Account\Mail\Invoice\Actions\InvoiceEmail;
use Systems365\Account\Models\FullReconcile;
use Systems365\Account\Models\Move as AccountMove;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\PartialReconcile;
use Systems365\Account\Models\Partner;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\EmailService;
use Systems365\Support\Traits\PDFHandler;

class MoveWorkflow
{
    use PDFHandler;

    public function cancel(AccountMove $move, ?string $reason = null): AccountMove
    {
        $wasPosted = $move->state === MoveState::POSTED;

        $this->assertReasonGiven($move, $reason);

        // A posted document can be cancelled in one step (UX finding,
        // 2026-12-04), but not one with a payment or credit applied: the
        // match would stay on cancelled lines and the money would look spent.
        // Removing payments is a deliberate step, never a side effect.
        if ($wasPosted && $this->hasAppliedPayments($move)) {
            throw new Exception(__('accounts::account-manager.change-reason.cancel-has-payments'));
        }

        $move->state = MoveState::CANCEL;

        $move->save();

        $move = app(MoveCalculator::class)->recompute($move);

        $move->refresh();

        $this->stampLineStates($move, MoveState::CANCEL);

        if ($wasPosted) {
            $this->recordReason($move, 'cancelled', (string) $reason);
        }

        MoveCancelled::dispatch($move);

        return $move;
    }

    public function post(AccountMove $move): AccountMove
    {
        $this->assertPostable($move);

        $move->state = MoveState::POSTED;

        $move->posted_before = true;

        $move->save();

        $move = app(MoveCalculator::class)->recompute($move);

        $move->refresh();

        $this->stampLineStates($move, MoveState::POSTED);

        $move->refresh();

        if ($move->reversedEntry?->state == MoveState::POSTED) {
            $this->reconcileAgainstReversedEntry($move);
        }

        $this->bumpPartnerRanks($move);

        MoveConfirmed::dispatch($move);

        return $move;
    }

    public function markChecked(AccountMove $move): AccountMove
    {
        $move->checked = true;

        $move->save();

        return app(MoveCalculator::class)->recompute($move);
    }

    public function resetToDraft(AccountMove $move, ?string $reason = null): AccountMove
    {
        if (! in_array($move->state, [MoveState::CANCEL, MoveState::POSTED])) {
            throw new Exception('Only posted/cancelled journal entries can be reset to draft.');
        }

        $wasPosted = $move->state === MoveState::POSTED;

        $this->assertReasonGiven($move, $reason);

        $this->assertNotExchangeDifference($move);

        $reconciler = app(Reconciler::class);

        $move->lines->each(function (MoveLine $line) use ($reconciler) {
            $line->matchedDebits->each(fn ($partial) => $reconciler->unReconcile($partial));

            $line->matchedCredits->each(fn ($partial) => $reconciler->unReconcile($partial));
        });

        $move->state = MoveState::DRAFT;

        $move->payment_state = PaymentState::NOT_PAID;

        $move->save();

        $move = app(MoveCalculator::class)->recompute($move);

        $move->save();

        $move->refresh();

        $this->stampLineStates($move, MoveState::DRAFT);

        if ($wasPosted) {
            $this->recordReason($move, 'reset', (string) $reason);
        }

        MoveDrafted::dispatch($move);

        return $move;
    }

    public function reverse(Collection $moves, array $defaultValuesPerMove = [], bool $cancel = false): Collection
    {
        if ($cancel) {
            // UF-044d (upstream #1728): unreconcile through the Reconciler, as
            // resetToDraft() does. Deleting the partials bare left the other
            // side's residual and "reconciled" flag untouched, so an invoice
            // paid by a reversed entry stayed Paid while the ledger said the
            // customer still owed it.
            $reconciler = app(Reconciler::class);

            $moves->flatMap(fn (AccountMove $move) => $move->lines)->each(function (MoveLine $line) use ($reconciler) {
                $line->matchedDebits->each(fn ($partial) => $reconciler->unReconcile($partial));

                $line->matchedCredits->each(fn ($partial) => $reconciler->unReconcile($partial));
            });

            // The reversal copies these lines; read them again after the
            // unreconcile restored their residuals.
            $moves->each(fn (AccountMove $move) => $move->load('lines'));
        }

        $reversals = collect();

        foreach ($moves->values() as $index => $move) {
            $reversals->push($this->buildReversal($move, $defaultValuesPerMove[$index] ?? []));
        }

        foreach ($reversals as $reversal) {
            foreach ($reversal->lines as $line) {
                if ($reversal->move_type === MoveType::ENTRY || $line->display_type === DisplayType::COGS) {
                    // Debit and credit swap with the balance (UF-044d,
                    // 2026-12-17). On a journal entry MoveLine::computeBalance()
                    // recomputes balance as debit - credit when the reversal is
                    // posted, so flipping the balance alone was undone: the
                    // "reversal" of a payment entry posted the same amounts
                    // again and the customer's account was credited twice.
                    $line->update([
                        'balance'         => -$line->balance,
                        'debit'           => $line->credit,
                        'credit'          => $line->debit,
                        'amount_currency' => -$line->amount_currency,
                    ]);
                }
            }
        }

        if ($cancel) {
            $reversals->each(fn (AccountMove $reversal) => $this->post($reversal));
        }

        $moves->each(fn (AccountMove $move) => MoveReversed::dispatch($move));

        return $reversals;
    }

    protected function buildReversal(AccountMove $move, array $defaultValues): AccountMove
    {
        $reversal = $move->replicate();

        $reversal->fill(array_merge($defaultValues, [
            'move_type'         => $move->typeReverseMapping[$move->move_type->value],
            'reversed_entry_id' => $move->id,
            'partner_id'        => $move->partner_id,
        ]));

        $reversal->state = MoveState::DRAFT;

        $reversal->posted_before = false;

        $reversal->name = null;

        $reversal->save();

        foreach ($move->lines as $line) {
            $copy = $line->replicate();

            $copy->move_id = $reversal->id;

            $copy->save();
        }

        return app(MoveCalculator::class)->recompute($reversal);
    }

    public function sendByEmail(AccountMove $move, array $data, array $attachments = []): AccountMove
    {
        $partners = $this->emailableRecipients($move, (array) $data['partners']);

        // UF-044m (upstream #1810): with nobody to email, the invoice used to
        // get a "sent" chatter message and a success notice. Now a warning,
        // and nothing is recorded as sent.
        if ($partners->isEmpty()) {
            Notification::make()
                ->warning()
                ->title(__('accounts::filament/resources/invoice/actions/print-and-send.modal.notification.no-recipient.title'))
                ->body(__('accounts::filament/resources/invoice/actions/print-and-send.modal.notification.no-recipient.body'))
                ->send();

            return $move;
        }

        $view = 'accounts::mail/invoice/actions/invoice';

        $attachments = array_merge(array_map(fn ($file) => ['path' => $file, 'name' => basename($file)], $data['files']), $attachments);

        $lastPartner = null;

        // "Copy me" (IZ-4): one copy for the sender, on the first message,
        // not one per recipient.
        $cc = filled($data['cc'] ?? null) ? (string) $data['cc'] : null;

        foreach ($partners as $partner) {
            $lastPartner = $partner;

            app(EmailService::class)->send(
                mailClass: InvoiceEmail::class,
                view: $view,
                payload: $this->buildEmailPayload($move, $partner, $data),
                attachments: $attachments,
                companyId: (int) $move->company_id,
                cc: $cc,
            );

            $cc = null;
        }

        $move->addMessage([
            'from' => ['company' => current_company()->toArray()],
            'body' => view($view, ['payload' => $this->buildEmailPayload($move, $lastPartner, $data)])->render(),
            'type' => 'comment',
        ], Auth::user()->id);

        Notification::make()
            ->success()
            ->title($data['notification_title'] ?? __('accounts::filament/resources/invoice/actions/print-and-send.modal.notification.invoice-sent.title'))
            ->body($data['notification_body'] ?? __('accounts::filament/resources/invoice/actions/print-and-send.modal.notification.invoice-sent.sent-to', [
                // Names the people emailed. Escaped: names are user input and
                // the notification body is rendered as HTML.
                'recipients' => e($partners->map(fn (Partner $partner): string => $partner->name.' ('.$partner->email.')')->join(', ')),
            ]))
            ->send();

        return $move;
    }

    /**
     * The chosen contacts that can actually be emailed: this invoice's
     * company's own or shared contacts (`Partner::recipientsForCompany()`,
     * which refuses any other id) that have an email address.
     *
     * @param  array<int, int|string>  $partnerIds
     * @return Collection<int, Partner>
     */
    public function emailableRecipients(AccountMove $move, array $partnerIds): Collection
    {
        // The invoice's company decides who may receive it, whoever is acting.
        return Partner::recipientsForCompany($partnerIds, $move->company_id)
            ->filter(fn (Partner $partner): bool => filled($partner->email))
            ->values()
            ->toBase();
    }

    /**
     * A posted customer invoice that is still unpaid and past its due date.
     * Bills, credit notes, and invoices due today are not chased from here.
     */
    public function canSendReminder(AccountMove $move): bool
    {
        $due = $move->invoice_date_due;

        return $move->move_type === MoveType::OUT_INVOICE
            && $move->state === MoveState::POSTED
            && in_array($move->payment_state, [PaymentState::NOT_PAID, PaymentState::PARTIAL], true)
            && $due !== null
            && $due->copy()->startOfDay()->lt(now()->startOfDay());
    }

    /**
     * Plan 10 D6 (user, 2026-11-27): a manual reminder. The mail waits until
     * the transaction commits, and the recipient is this invoice's own
     * customer. A partner id is not accepted from the caller.
     */
    public function sendReminder(AccountMove $move): AccountMove
    {
        $this->assertReminder($move);

        $moveId = (int) $move->id;

        DB::afterCommit(function () use ($moveId): void {
            $fresh = AccountMove::withoutGlobalScopes()->find($moveId);

            if ($fresh === null) {
                return;
            }

            $this->deliverReminder($fresh);
        });

        return $move;
    }

    /**
     * Sends the reminder. Called after commit, and by tests: a test
     * transaction rolls back, so afterCommit does not run there.
     */
    public function deliverReminder(AccountMove $move): AccountMove
    {
        $recipient = $this->assertReminder($move);

        // The invoice's company owns the PDF and sender details, including in all-company views.
        return app(CompanyContext::class)->runFor((int) $move->company_id, function () use ($move, $recipient): AccountMove {
            $pdf = $this->generatePDF(view('accounts::invoice/actions/preview.index', ['record' => $move])->render())->output();

            return $this->sendByEmail($move, [
                'partners'           => [(int) $recipient->id],
                'subject'            => __('accounts::filament/resources/invoice/actions/send-reminder.subject', [
                    'number' => $move->name,
                ]),
                'description'        => $this->reminderDescription($move, $recipient),
                'files'              => [],
                'notification_title' => __('accounts::filament/resources/invoice/actions/send-reminder.saved'),
                'notification_body'  => __('accounts::filament/resources/invoice/actions/send-reminder.description'),
            ], [['data' => $pdf, 'name' => PreviewAction::fileName($move).'.pdf', 'mime' => 'application/pdf']]);
        });
    }

    public function assertReminder(AccountMove $move): Partner
    {
        if (! $this->canSendReminder($move)) {
            throw ValidationException::withMessages([
                'invoice' => __('accounts::filament/resources/invoice/actions/send-reminder.not-overdue'),
            ]);
        }

        if (! app(CompanyContext::class)->mayWriteTo($move->company_id)) {
            throw ValidationException::withMessages([
                'company' => __('accounts::filament/resources/invoice/actions/send-reminder.company'),
            ]);
        }

        // Showing a button is not authority to email a customer's financial document.
        if (! InvoiceReminders::maySend(auth()->user(), (int) $move->company_id)) {
            throw ValidationException::withMessages(['permission' => __(InvoiceReminders::LANG.'.permission')]);
        }

        $partnerId = (int) ($move->commercial_partner_id ?: $move->partner_id);

        $recipients = Partner::recipientsForCompany([$partnerId], (int) $move->company_id);

        $recipient = $recipients->first(fn (Partner $partner): bool => filled($partner->email));

        if (! $recipient instanceof Partner) {
            throw ValidationException::withMessages([
                'partners' => __('accounts::filament/resources/invoice/actions/send-reminder.no-email'),
            ]);
        }

        return $recipient;
    }

    private function reminderDescription(AccountMove $move, Partner $recipient): string
    {
        $lang = 'accounts::filament/resources/invoice/actions/send-reminder';
        $strong = fn (?string $value): string => '<strong>'.e((string) $value).'</strong>';

        return collect([
            __($lang.'.greeting', ['name' => e((string) $recipient->name)]),
            __($lang.'.body', [
                'number'  => $strong($move->name),
                'company' => $strong($move->company?->name),
                'amount'  => $strong(money($move->amount_residual, $move->currency?->name)),
            ]),
        ])->map(fn (string $paragraph): string => '<p>'.$paragraph.'</p>')->join('');
    }

    protected function buildEmailPayload(AccountMove $move, $partner, array $data): array
    {
        return [
            'record_name' => $move->name,
            'model_name'  => class_basename($move),
            'subject'     => $data['subject'],
            'description' => $data['description'],
            'summary'     => $this->emailSummary($move),
            'to'          => [
                'address' => $partner?->email,
                'name'    => $partner?->name,
            ],
        ];
    }

    /**
     * The card at the top of a customer invoice email (IZ-4, invoice parity plan; Zoho
     * shows the amount, number and dates before the message). Plain values:
     * the mail view escapes them. Only for customer invoices and credit
     * notes; other documents keep the message alone.
     *
     * @return array<string, string>|null
     */
    protected function emailSummary(AccountMove $move): ?array
    {
        if (! in_array($move->move_type, [MoveType::OUT_INVOICE, MoveType::OUT_REFUND], true)) {
            return null;
        }

        $currency = $move->currency?->name;

        return array_filter([
            'company'      => (string) $move->company?->name,
            'number'       => (string) $move->name,
            'amount'       => money($move->amount_total, $currency),
            'balance'      => float_compare((float) $move->amount_residual, (float) $move->amount_total, precisionRounding: $move->currency?->rounding ?? 0.01) === 0
                ? ''
                : money($move->amount_residual, $currency),
            'invoice_date' => $move->invoice_date?->translatedFormat('j M Y') ?? '',
            'due_date'     => $move->invoice_date_due?->translatedFormat('j M Y') ?? '',
        ], fn (string $value): bool => $value !== '');
    }

    public function assertPostable(AccountMove $move): void
    {
        if (! $move->partner_id) {
            if ($move->isSaleDocument(true)) {
                throw new Exception(__('accounts::account-manager.post-action-validate.customer-required'));
            }

            if ($move->isPurchaseDocument(true)) {
                throw new Exception(__('accounts::account-manager.post-action-validate.vendor-required'));
            }
        }

        if ($move->partnerBank?->trashed()) {
            throw new Exception(__('accounts::account-manager.post-action-validate.bank-archived'));
        }

        if (float_compare($move->amount_total, 0, precisionRounding: $move->currency->rounding) < 0) {
            throw new Exception(__('accounts::account-manager.post-action-validate.negative-amount'));
        }

        if (! $move->invoice_date) {
            if ($move->isSaleDocument(true)) {
                $move->invoice_date = now();
            } elseif ($move->isPurchaseDocument(true)) {
                throw new Exception(__('accounts::account-manager.post-action-validate.date-required'));
            }
        }

        if (in_array($move->state, [MoveState::POSTED, MoveState::CANCEL])) {
            throw new Exception(__('accounts::account-manager.post-action-validate.draft-state-required'));
        }

        if ($move->lines->isEmpty()) {
            throw new Exception(__('accounts::account-manager.post-action-validate.lines-required'));
        }

        if ($move->lines->some(fn (MoveLine $line) => $line->account && $line->account->deprecated)) {
            throw new Exception(__('accounts::account-manager.post-action-validate.account-deprecated'));
        }

        if (! $move->journal) {
            throw new Exception(__('accounts::account-manager.post-action-validate.journal-archived'));
        }

        if (! $move->currency) {
            throw new Exception(__('accounts::account-manager.post-action-validate.currency-archived'));
        }

        // An invoice in another currency with no rate (0 or empty) would be
        // booked at the wrong company-currency amount with nothing on screen:
        // #434 in a DRC test company posted USD 100 as 100 CDF (2026-12-04,
        // v1.18.38). Refuse rather than post it.
        if (
            $move->isInvoice(true)
            && (int) $move->currency_id !== (int) $move->company?->currency_id
            && ! ((float) $move->invoice_currency_rate > 0)
        ) {
            throw new Exception(__('accounts::account-manager.post-action-validate.rate-missing', ['currency' => $move->currency->name]));
        }

        // A manual journal entry whose debits and credits differ must never
        // be posted: it puts the books out of balance. Ported alone from
        // upstream 99fd7c7e8 (review, 2026-11-11). Invoices and bills are
        // balanced by computeAccountMove() and are not checked here.
        if ($move->move_type === MoveType::ENTRY) {
            $balance = $move->lines->sum(fn (MoveLine $line) => (float) $line->debit - (float) $line->credit);

            if (! float_is_zero($balance, precisionRounding: $move->currency->rounding)) {
                throw new Exception(__('accounts::account-manager.post-action-validate.unbalanced'));
            }
        }
    }

    /**
     * Accounting plan, A2b (user, 2026-11-13, "like Zoho Books"): undoing
     * a confirmed document needs a reason, because customers ask for price
     * changes after the fact and the history must say why the figures moved.
     * Drafts and cancelled documents need none: they were never in the books.
     * Checked here, not on the screen, so every caller is held to it; the API
     * supplies its own wording when a client sends none.
     *
     * @throws Exception
     */
    /**
     * Whether any line of the document is matched with a payment, a credit
     * note or another entry. Read past the global scopes by the document's
     * own line ids, so the answer does not depend on who is looking.
     */
    public function hasAppliedPayments(AccountMove $move): bool
    {
        $lineIds = MoveLine::withoutGlobalScopes()->where('move_id', $move->getKey())->pluck('id');

        if ($lineIds->isEmpty()) {
            return false;
        }

        return PartialReconcile::withoutGlobalScopes()
            ->where(fn ($query) => $query->whereIn('debit_move_id', $lineIds)->orWhereIn('credit_move_id', $lineIds))
            ->exists();
    }

    protected function assertReasonGiven(AccountMove $move, ?string $reason): void
    {
        if ($move->state === MoveState::POSTED && trim((string) $reason) === '') {
            throw new Exception(__('accounts::account-manager.change-reason.required'));
        }
    }

    /**
     * Written to the document's own history with who and when, under the
     * document's company (not the session's), so the company activity log
     * (plan #1, CR-11) finds it.
     */
    protected function recordReason(AccountMove $move, string $action, string $reason): void
    {
        $move->addMessage([
            'type'       => 'comment',
            'company_id' => $move->company_id,
            'body'       => e(__('accounts::account-manager.change-reason.'.$action, ['reason' => trim($reason)])),
            // An event and the reason as data put it in the company Activity
            // log (CR-11), which lists rows with an event and shows the reason.
            'event'      => $action,
            'properties' => ['reason' => trim($reason)],
        ]);
    }

    protected function assertNotExchangeDifference(AccountMove $move): void
    {
        $partialIds = PartialReconcile::where('exchange_move_id', $move->id)->pluck('id')->unique();

        $fullIds = FullReconcile::where('exchange_move_id', $move->id)->pluck('id')->unique();

        if ($partialIds->merge($fullIds)->isNotEmpty()) {
            throw new Exception('You cannot reset to draft an exchange difference journal entry.');
        }
    }

    protected function stampLineStates(AccountMove $move, MoveState $state): void
    {
        foreach ($move->lines as $line) {
            $line->update(['parent_state' => $state]);
        }
    }

    protected function reconcileAgainstReversedEntry(AccountMove $move): void
    {
        $reconciler = app(Reconciler::class);

        $reconciler->reconcileReversals(collect([$move->reversedEntry]), collect([$move]));

        $provisionalNumbers = $move->lines
            ->filter(fn (MoveLine $line) => ! empty($line->matching_number) && str_starts_with($line->matching_number, 'I'))
            ->pluck('matching_number')
            ->unique()
            ->values();

        if ($provisionalNumbers->isEmpty()) {
            return;
        }

        $grouped = MoveLine::with(['move', 'account'])
            ->whereIn('matching_number', $provisionalNumbers)
            ->get()
            ->groupBy(fn (MoveLine $line) => $line->matching_number.':'.$line->account_id);

        foreach ($grouped as $lines) {
            if (! $lines->every(fn (MoveLine $line) => $line->move->state === MoveState::POSTED)) {
                continue;
            }

            $account = $lines->first()->account;

            if (! $account->reconcile) {
                $account->update(['reconcile' => true]);
            }

            $reconciler->reconcile($lines);
        }
    }

    protected function bumpPartnerRanks(AccountMove $move): void
    {
        if ($move->isSaleDocument()) {
            $move->partner?->update(['customer_rank' => DB::raw('COALESCE(customer_rank, 0) + 1')]);

            return;
        }

        if ($move->isPurchaseDocument()) {
            $move->partner?->update(['supplier_rank' => DB::raw('COALESCE(supplier_rank, 0) + 1')]);

            return;
        }

        if ($move->move_type != MoveType::ENTRY) {
            return;
        }

        foreach ([
            [AccountType::ASSET_RECEIVABLE, 'customer_rank'],
            [AccountType::LIABILITY_PAYABLE, 'supplier_rank'],
        ] as [$accountType, $column]) {
            $move->lines
                ->filter(fn (MoveLine $line) => $line->partner_id && $line->account->account_type == $accountType)
                ->pluck('partner')
                ->unique()
                ->each(fn ($partner) => $partner?->update([$column => DB::raw("COALESCE({$column}, 0) + 1")]));
        }
    }
}
