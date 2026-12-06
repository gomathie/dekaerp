<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\PaymentMethodLine;
use Systems365\Account\Models\PaymentRegister;
use Systems365\Account\Services\PaymentWaysProvisioner;
use Systems365\Account\Services\QuickPayment;
use Systems365\Accounting\Models\Journal;
use Systems365\Support\Models\Company;
use Throwable;

class PayAction extends Action
{
    protected bool|Closure $hasDatabaseTransactions = true;

    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.pay';
    }

    protected function getAvailablePartnerBanks(PaymentRegister $paymentRegister, $journalId): Collection
    {
        $batch = data_get($paymentRegister->batches, '0');

        $journal = $journalId ? Journal::find($journalId) : null;

        if (! $batch || ! $journal) {
            return collect();
        }

        return $paymentRegister->getBatchAvailablePartnerBanks($batch, $journal);
    }

    protected function resolvePartnerBankId(PaymentRegister $paymentRegister, $journalId): ?int
    {
        $availablePartnerBanks = $this->getAvailablePartnerBanks($paymentRegister, $journalId);

        $partnerBankId = data_get($paymentRegister->batches, '0.payment_values.partner_bank_id');

        if ($partnerBankId && $availablePartnerBanks->pluck('id')->contains($partnerBankId)) {
            return $partnerBankId;
        }

        return $availablePartnerBanks->first()?->id;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('accounts::filament/resources/invoice/actions/pay-action.title'))
            // "Record payment", Zoho style (user, 2026-11-26): the main next
            // step on a confirmed invoice or bill that is not fully paid.
            ->color('primary')
            ->schema(function (Schema $schema) {
                $paymentRegister = new PaymentRegister;
                $unusedCredit = 0.0;

                try {
                    $paymentRegister->lines = $this->getRecord()->lines;
                    $paymentRegister->company = $this->getRecord()->company;
                    $paymentRegister->currency = $this->getRecord()->currency;
                    $paymentRegister->currency_id = $this->getRecord()->currency_id;
                    $paymentRegister->payment_type = $this->getRecord()->isInbound(true)
                        ? PaymentType::RECEIVE
                        : PaymentType::SEND;
                    $paymentRegister->computeBatches();
                    $paymentRegister->computeAvailableJournalIds();
                    // Last way this user used for this company (U98), still
                    // limited to the journals this document can pay through.
                    $paymentRegister->journal_id = QuickPayment::rememberedJournalId(
                        (int) $this->getRecord()->company_id,
                        $paymentRegister->available_journal_ids,
                        $paymentRegister->payment_type,
                    ) ?? ($paymentRegister->available_journal_ids[0] ?? null);
                    $paymentRegister->journal = Journal::find($paymentRegister->journal_id);

                    $paymentRegister->computePaymentMethodLineId();

                    $amountsToPay = $paymentRegister->getTotalAmountsToPay($paymentRegister->batches);
                    $paymentRegister->amount = $amountsToPay['amount_by_default'];
                    // Apply is the default (U97), so the amount starts at what
                    // is left after the customer's unused credit.
                    $unusedCredit = QuickPayment::unusedCustomerCredit($this->getRecord())['amount'];

                    if ($unusedCredit > 0) {
                        $paymentRegister->amount = max(0, round((float) $paymentRegister->amount - $unusedCredit, 2));
                    }

                    $paymentRegister->computeInstallmentsMode();
                } catch (Throwable $e) {
                    // Reported, and a plain sentence for the user: the raw
                    // message ("Call to a member function isZero() on null")
                    // reached a client and never reached Sentry (2026-11-19).
                    report($e);

                    Notification::make()
                        ->title(__('accounts::filament/resources/invoice/actions/pay-action.notifications.payment-failed.title'))
                        ->body(__('accounts::filament/resources/invoice/actions/pay-action.notifications.payment-failed.plain-body'))
                        ->danger()
                        ->send();
                }

                return $schema->components([
                    /*
                     * One question first (user, 2026-11-19, after comparing Zoho
                     * Books): how it was paid, how much, when. Everything else is
                     * already defaulted and waits under More options.
                     */
                    Group::make()
                        ->schema([
                            Toggle::make('apply_unused_credit')
                                ->label(fn (): ?string => QuickPayment::unusedCreditQuestion($this->getRecord()))
                                ->default(true)
                                ->visible(fn (): bool => QuickPayment::unusedCreditQuestion($this->getRecord()) !== null)
                                ->dehydrated(fn (): bool => QuickPayment::unusedCreditQuestion($this->getRecord()) !== null)
                                ->live()
                                ->afterStateUpdated(function (Set $set, bool $state) use ($paymentRegister, $unusedCredit): void {
                                    $due = (float) ($paymentRegister->getTotalAmountsToPay($paymentRegister->batches)['amount_by_default'] ?? 0);
                                    $paymentRegister->amount = $state ? max(0, round($due - $unusedCredit, 2)) : $due;
                                    $paymentRegister->computeInstallmentsMode();

                                    $set('amount', $paymentRegister->amount);
                                    $set('installments_mode', $paymentRegister->installments_mode);
                                }),
                            Select::make('journal_id')
                                ->relationship(
                                    'journal',
                                    'name',
                                    modifyQueryUsing: fn (Builder $query) => $query->whereIn('id', $paymentRegister->available_journal_ids)
                                )
                                ->label(__('accounts::filament/resources/invoice/actions/pay-action.form.fields.paid-how'))
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->default(fn () => $paymentRegister->journal_id)
                                // "Add your own" way to pay (user, 2026-11-19): a journal
                                // with its own account, for whoever may create journals.
                                ->createOptionForm([
                                    TextInput::make('name')
                                        ->label(__('accounts::filament/resources/invoice/actions/pay-action.form.fields.new-way'))
                                        ->required()
                                        ->maxLength(64),
                                ])
                                ->createOptionUsing(fn (array $data, $record): ?int => app(PaymentWaysProvisioner::class)
                                    ->addWay(Company::withoutGlobalScopes()->findOrFail($record->company_id), $data['name']))
                                ->createOptionAction(fn (Action $action) => $action
                                    ->visible(fn (): bool => (bool) Auth::user()?->can('create', Journal::class)))
                                ->afterStateUpdated(function (Set $set, Get $get) use ($paymentRegister) {
                                    $paymentRegister->journal_id = $get('journal_id');
                                    $paymentRegister->journal = Journal::find($get('journal_id'));
                                    $paymentRegister->computePaymentMethodLineId();

                                    $set('payment_method_line_id', $paymentRegister->payment_method_line_id);
                                    $set('partner_bank_id', $this->resolvePartnerBankId($paymentRegister, $get('journal_id')));
                                }),

                            Hidden::make('installments_mode')
                                ->default($paymentRegister->installments_mode),
                            TextInput::make('amount')
                                ->label(__('accounts::filament/resources/invoice/actions/pay-action.form.fields.amount'))
                                ->prefix(fn ($record) => $record->currency->symbol ?? '')
                                ->default($paymentRegister->amount)
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (Set $set, $state) use ($paymentRegister) {
                                    $paymentRegister->amount = $state;
                                    $paymentRegister->computeInstallmentsMode();
                                    $set('installments_mode', $paymentRegister->installments_mode);
                                })
                                ->helperText(function (Get $get) use ($paymentRegister, $unusedCredit) {
                                    $paymentRegister->amount = $get('amount') ?? $paymentRegister->amount;
                                    $paymentRegister->installments_mode = $get('installments_mode') ?? $paymentRegister->installments_mode;

                                    $due = (float) ($paymentRegister->getTotalAmountsToPay($paymentRegister->batches)['amount_by_default'] ?? 0);
                                    // The balance includes the credit when Apply
                                    // is on, so it does not show money that the
                                    // credit will already have settled.
                                    $applyCredit = $unusedCredit > 0 && ($get('apply_unused_credit') ?? true);
                                    $stillDue = $applyCredit ? max(0, round($due - $unusedCredit, 2)) : $due;
                                    $lines = array_map(
                                        fn (string $line): string => e($line),
                                        QuickPayment::remainderLines($stillDue, (float) ($get('amount') ?? 0), $paymentRegister->currency?->name),
                                    );

                                    $switchValues = $paymentRegister->computeInstallmentsSwitchValues();

                                    if ($switchValues['installments_switch_html']) {
                                        $lines[] = $switchValues['installments_switch_html'];
                                    }

                                    return new HtmlString(implode('<br>', $lines));
                                })
                                ->hintAction(
                                    Action::make('toggleInstallments')
                                        ->label(function (Get $get) use ($paymentRegister) {
                                            $installmentsMode = $get('installments_mode') ?? $paymentRegister->installments_mode;

                                            return $installmentsMode === 'full' ? 'installments' : 'full amount';
                                        })
                                        ->link()
                                        ->action(function (Set $set, Get $get) use ($paymentRegister) {
                                            $switchValues = $paymentRegister->computeInstallmentsSwitchValues();

                                            if ($switchValues['installments_switch_amount'] > 0) {
                                                $paymentRegister->amount = $switchValues['installments_switch_amount'];
                                                $paymentRegister->computeInstallmentsMode();

                                                $set('amount', $paymentRegister->amount);
                                                $set('installments_mode', $paymentRegister->installments_mode);
                                            }
                                        })
                                ),
                            DatePicker::make('payment_date')
                                ->native(false)
                                ->label(__('accounts::filament/resources/invoice/actions/pay-action.form.fields.payment-date'))
                                ->default(now())
                                ->required(),
                            // U40 (2026-12-01): beside the date, as Zoho shows Reference#,
                            // so a bank or Mobile Money transaction id is typed where it is
                            // seen. It was under More options. Still the invoice number by
                            // default and still required: what is saved does not change.
                            TextInput::make('communication')
                                ->label(__('accounts::filament/resources/invoice/actions/pay-action.form.fields.communication'))
                                ->helperText(__('accounts::filament/resources/invoice/actions/pay-action.form.fields.communication-help'))
                                ->default(function ($record) {
                                    return $record->name;
                                })
                                ->required(),
                        ])
                        ->columnSpanFull(),

                    Section::make(__('accounts::filament/resources/invoice/actions/pay-action.form.more-options'))
                        ->collapsed()
                        ->schema([
                            Select::make('payment_method_line_id')
                                ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.accounting.fields.payment-method'))
                                ->required()
                                ->searchable()
                                ->preload()
                                ->live()
                                ->default($paymentRegister->payment_method_line_id)
                                ->relationship(
                                    name: 'paymentMethodLine',
                                    titleAttribute: 'name',
                                    modifyQueryUsing: function (Builder $query, Get $get) {
                                        $journal = Journal::find($get('journal_id'));

                                        if (! $journal) {
                                            return $query->whereRaw('1 = 0');
                                        }

                                        $paymentMethodLineIds = $journal->getAvailablePaymentMethodLines(
                                            $this->getRecord()->isInbound(true)
                                                ? PaymentType::RECEIVE
                                                : PaymentType::SEND
                                        )->pluck('id');

                                        $query->whereIn('id', $paymentMethodLineIds);
                                    }
                                )
                                ->getOptionLabelFromRecordUsing(fn ($record) => $record->display_name)
                                ->afterStateUpdated(function (Set $set, Get $get) use ($paymentRegister) {
                                    $paymentRegister->payment_method_line_id = $get('payment_method_line_id');
                                    $paymentRegister->paymentMethodLine = PaymentMethodLine::find($get('payment_method_line_id'));
                                    $paymentRegister->journal = Journal::find($get('journal_id'));
                                    $paymentRegister->computeShowRequirePartnerBank();
                                }),
                            Select::make('partner_bank_id')
                                ->relationship(
                                    'partnerBank',
                                    'account_number',
                                    modifyQueryUsing: function (Builder $query, Get $get) use ($paymentRegister) {
                                        $query
                                            ->withTrashed()
                                            ->whereIn('id', $this->getAvailablePartnerBanks($paymentRegister, $get('journal_id'))->pluck('id'));
                                    }
                                )
                                ->getOptionLabelFromRecordUsing(function ($record): string {
                                    return $record->account_number.' - '.$record->bank?->name.($record->trashed() ? ' (Deleted)' : '');
                                })
                                ->disableOptionWhen(function ($label) {
                                    return str_contains($label, ' (Deleted)');
                                })
                                ->label(__('accounts::filament/resources/invoice/actions/pay-action.form.fields.recipient-bank-account'))
                                ->default(fn () => $this->resolvePartnerBankId($paymentRegister, $paymentRegister->journal_id))
                                ->searchable()
                                ->preload()
                                ->required(function (Get $get) use ($paymentRegister) {
                                    $journal = Journal::find($get('journal_id'));

                                    if (! $journal) {
                                        return false;
                                    }

                                    $paymentRegister->journal = $journal;
                                    $paymentRegister->payment_method_line_id = $get('payment_method_line_id');
                                    $paymentRegister->paymentMethodLine = PaymentMethodLine::find($get('payment_method_line_id'));

                                    if (! $paymentRegister->paymentMethodLine) {
                                        return false;
                                    }

                                    $paymentRegister->computeShowRequirePartnerBank();

                                    return $paymentRegister->require_partner_bank_account && $paymentRegister->show_partner_bank_account;
                                })
                                ->visible(function (Get $get) use ($paymentRegister) {
                                    $journal = Journal::find($get('journal_id'));

                                    if (! $journal) {
                                        return false;
                                    }

                                    $paymentRegister->journal = $journal;
                                    $paymentRegister->payment_method_line_id = $get('payment_method_line_id');
                                    $paymentRegister->paymentMethodLine = PaymentMethodLine::find($get('payment_method_line_id'));

                                    if (! $paymentRegister->paymentMethodLine) {
                                        return false;
                                    }

                                    $paymentRegister->computeShowRequirePartnerBank();

                                    return $paymentRegister->show_partner_bank_account;
                                })
                                ->disabled($this->getRecord()->isInbound(true))
                                ->dehydrated(),
                            Select::make('currency_id')
                                ->label(__('accounts::filament/resources/invoice/actions/pay-action.form.fields.currency'))
                                ->relationship(
                                    name: 'currency',
                                    titleAttribute: 'name',
                                    // CR-6: the invoice's company decides which currencies may pay it.
                                    modifyQueryUsing: fn (Builder $query, $record) => $query->active()->permittedFor($record?->company_id ?: current_company_id()),
                                )
                                // The invoice's own currency, never the journal's: a GHS
                                // company's bank journal created in USD made every GHS
                                // invoice pay in USD, which then failed to match the
                                // invoice ("isZero() on null", TRACE365, 2026-11-19).
                                ->default(fn ($record) => $record->currency_id)
                                ->required()
                                ->searchable()
                                ->preload()
                                ->required(),
                            // U41 (user 2026-12-01, Zoho): the bank kept a fee.
                            // The amount above is what the customer paid; the
                            // fee is booked to an expense in the same entry and
                            // the invoice is settled in full. Every rule is in
                            // QuickPayment::withBankCharges().
                            TextInput::make('bank_charges')
                                ->label(__('accounts::filament/resources/invoice/actions/pay-action.bank-charges.label'))
                                ->helperText(__('accounts::filament/resources/invoice/actions/pay-action.bank-charges.helper'))
                                ->numeric()
                                ->minValue(0)
                                ->default(0)
                                ->prefix(fn ($record) => $record->currency->symbol ?? '')
                                ->live(onBlur: true)
                                ->visible(fn ($record): bool => (bool) $record?->isInbound(true)),
                            Select::make('bank_charges_account_id')
                                ->label(__('accounts::filament/resources/invoice/actions/pay-action.bank-charges.account'))
                                ->options(fn ($record): array => QuickPayment::bankChargeAccounts((int) $record->company_id))
                                ->default(fn ($record): ?int => QuickPayment::defaultBankChargeAccountId((int) $record->company_id))
                                ->searchable()
                                ->required(fn (Get $get): bool => (float) ($get('bank_charges') ?? 0) > 0)
                                ->visible(fn (Get $get, $record): bool => (bool) $record?->isInbound(true) && (float) ($get('bank_charges') ?? 0) > 0),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ])
                    ->columns(2);
            })
            ->action(function (Move $record, $data, Component $livewire): void {
                try {
                    // Not a column on the payment register. Apply first, then
                    // record only the money still being paid, so the credit
                    // and the new payment are not both the whole invoice.
                    $applyCredit = (bool) ($data['apply_unused_credit'] ?? false);
                    $bankCharges = (float) ($data['bank_charges'] ?? 0);
                    $bankChargesAccountId = isset($data['bank_charges_account_id']) ? (int) $data['bank_charges_account_id'] : null;
                    unset($data['apply_unused_credit'], $data['bank_charges'], $data['bank_charges_account_id']);

                    if ($applyCredit) {
                        QuickPayment::applyUnusedCustomerCredit($record);
                        $record->refresh();
                    }

                    if ((float) ($data['amount'] ?? 0) <= 0) {
                        if (method_exists($livewire, 'refreshFormData')) {
                            $livewire->refreshFormData(['state', 'payment_state', 'amount_residual']);
                        }

                        $livewire->dispatch('refreshInvoiceSummary');

                        return;
                    }

                    $lineIds = $record->paymentTermLines
                        ->filter(fn ($line) => ! $line->reconciled)
                        ->pluck('id')
                        ->toArray();

                    // After any credit was applied, so "settles in full" is
                    // checked against what is really still due.
                    $data = QuickPayment::withBankCharges($record, $data, $bankCharges, $bankChargesAccountId);

                    $paymentRegister = PaymentRegister::create($data);

                    $paymentRegister->lines()->sync($lineIds);

                    $paymentRegister->refresh();

                    $paymentRegister->computeFromLines();

                    $paymentRegister->save();

                    AccountFacade::createPayments($paymentRegister);

                    $record->refresh();

                    if (method_exists($livewire, 'refreshFormData')) {
                        $livewire->refreshFormData(['state', 'payment_state', 'amount_residual']);
                    }

                    $livewire->dispatch('refreshInvoiceSummary');
                } catch (Throwable $e) {
                    Notification::make()
                        ->danger()
                        ->body($e->getMessage())
                        ->send();

                    $this->halt(shouldRollBackDatabaseTransaction: true);
                }
            })
            ->hidden(function (Move $record) {
                // Who may record a payment: one rule, shared with "Paid now".
                // Hidden actions cannot be called, so this also refuses a
                // crafted request.
                return ! QuickPayment::mayRecordPayment()
                    || $record->state != MoveState::POSTED
                    || ! in_array($record->payment_state, [
                        PaymentState::NOT_PAID,
                        PaymentState::PARTIAL,
                        PaymentState::IN_PAYMENT,
                    ]);
            });
    }
}
