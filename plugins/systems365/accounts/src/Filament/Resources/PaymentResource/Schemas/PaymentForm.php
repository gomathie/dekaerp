<?php

namespace Systems365\Account\Filament\Resources\PaymentResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\RecordSeveralAction;
use Systems365\Account\Filament\Resources\PaymentResource;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Partner;
use Systems365\Account\Models\Payment;
use Systems365\Account\Services\QuickPayment;
use Systems365\Field\Filament\Forms\Components\ProgressStepper as FormProgressStepper;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->disabled(fn ($record) => $record && $record->state !== PaymentStatus::DRAFT)
            ->components([
                FormProgressStepper::make('state')
                    ->hiddenLabel()
                    ->inline()
                    ->options(function ($record) {
                        $options = PaymentStatus::options();

                        if (
                            $record
                            && $record->state != PaymentStatus::NOT_PAID
                        ) {
                            unset($options[PaymentStatus::NOT_PAID->value]);
                        }

                        if (
                            $record
                            && $record->state != PaymentStatus::CANCELED
                        ) {
                            unset($options[PaymentStatus::CANCELED->value]);
                        }

                        if (
                            $record
                            && $record->state != PaymentStatus::REJECTED
                        ) {
                            unset($options[PaymentStatus::REJECTED->value]);
                        }

                        if ($record == null) {
                            unset($options[PaymentStatus::CANCELED->value]);
                        }

                        return $options;
                    })
                    ->default(PaymentStatus::DRAFT->value)
                    ->columnSpan('full')
                    ->disabled()
                    ->live()
                    ->reactive(),

                Section::make()
                    ->schema([
                        Group::make()
                            ->schema([
                                ToggleButtons::make('payment_type')
                                    ->label(__('accounts::filament/resources/payment.form.sections.fields.payment-type'))
                                    ->options(PaymentType::class)
                                    ->inline(true)
                                    // UF-044f (upstream #1809): the toggle could be
                                    // cleared, and a payment with no type posted as a
                                    // 0.00 supplier entry.
                                    ->required()
                                    ->live(),
                            ]),

                        Group::make()
                            ->schema([
                                Group::make()
                                    ->schema([
                                        Select::make('partner_id')
                                            ->label(
                                                fn (Get $get) => $get('payment_type') === PaymentType::RECEIVE
                                                    ? __('accounts::filament/resources/payment.form.sections.fields.customer')
                                                    : __('accounts::filament/resources/payment.form.sections.fields.vendor')
                                            )
                                            ->relationship(
                                                'partner',
                                                'name',
                                                fn (Builder $query, Get $get) => $query->orderBy('id')->withTrashed(),
                                            )
                                            ->getOptionLabelFromRecordUsing(fn ($record): string => $record->name.($record->trashed() ? ' (Deleted)' : ''))
                                            ->disableOptionWhen(fn ($label) => str_contains($label, ' (Deleted)'))
                                            ->reactive()
                                            ->afterStateUpdated(function (Set $set, $state, Component $livewire) {
                                                $partner = $state ? Partner::find($state) : null;

                                                $set('partner_bank_id', $partner?->bankAccounts->first()?->id);
                                                $set('payment_method_line_id', $partner?->propertyInboundPaymentMethodLine?->id);

                                                // Customer payments list the open invoices (U96).
                                                // Vendor payments do not set this flag.
                                                if (empty($livewire->allocatesOpenInvoices) || ! $state) {
                                                    return;
                                                }

                                                $rows = QuickPayment::allocationRows((int) $state);
                                                $set('allocations', $rows);
                                                $set('amount', round((float) collect($rows)->sum('amount'), 2));

                                                $companyId = QuickPayment::companyIdForPartner((int) $state);
                                                $journals = $companyId ? QuickPayment::receivableJournalIds($companyId) : [];
                                                $journalId = $companyId
                                                    ? (QuickPayment::rememberedJournalId($companyId, $journals, PaymentType::RECEIVE) ?? ($journals[0] ?? null))
                                                    : null;
                                                $set('journal_id', $journalId);

                                                if ($journalId) {
                                                    $payment = new Payment;
                                                    $payment->payment_type = PaymentType::RECEIVE;
                                                    $payment->journal_id = $journalId;
                                                    $payment->journal = Journal::find($journalId);
                                                    $payment->computePaymentMethodLineId();
                                                    $set('payment_method_line_id', $payment->payment_method_line_id);
                                                }
                                            })
                                            ->searchable()
                                            ->preload(),
                                        Placeholder::make('no_invoices')
                                            ->hiddenLabel()
                                            ->content(__('accounts::filament/resources/invoice/actions/record-several.none'))
                                            ->visible(fn (Get $get, Component $livewire): bool => ! empty($livewire->allocatesOpenInvoices)
                                                && QuickPayment::isReceive($get('payment_type'))
                                                && filled($get('partner_id'))
                                                && ($get('allocations') ?? []) === []),
                                        RecordSeveralAction::allocationsRepeater()
                                            ->visible(fn (Get $get, Component $livewire): bool => ! empty($livewire->allocatesOpenInvoices)
                                                && QuickPayment::isReceive($get('payment_type'))
                                                && filled($get('allocations'))),

                                        Group::make()
                                            ->schema([
                                                TextInput::make('amount')
                                                    ->label(__('accounts::filament/resources/payment.form.sections.fields.amount'))
                                                    ->default(0)
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->maxValue(99999999999)
                                                    ->required(),
                                                Select::make('currency_id')
                                                    ->label(__('accounts::filament/resources/payment.form.sections.fields.currency'))
                                                    ->relationship(
                                                        name: 'currency',
                                                        titleAttribute: 'name',
                                                        // CR-6: only the company's permitted currencies, when it has a list.
                                                        modifyQueryUsing: fn (Builder $query) => $query->active()->permittedFor(current_company_id()),
                                                    )
                                                    ->required()
                                                    ->searchable()
                                                    ->preload()
                                                    ->default(fn () => current_company()?->currency_id),
                                            ])
                                            ->columns(2),

                                        DatePicker::make('date')
                                            ->label(__('accounts::filament/resources/payment.form.sections.fields.date'))
                                            ->native(false)
                                            ->default(now())
                                            ->required(),
                                        TextInput::make('memo')
                                            ->label(__('accounts::filament/resources/payment.form.sections.fields.memo'))
                                            ->maxLength(255),
                                    ])
                                    ->columns(1),

                                Group::make()
                                    ->schema([
                                        Select::make('journal_id')
                                            ->label(__('accounts::filament/resources/payment.form.sections.fields.journal'))
                                            ->relationship(
                                                'journal',
                                                'name',
                                                modifyQueryUsing: fn (Builder $query) => $query->whereIn('type', [JournalType::BANK, JournalType::CASH, JournalType::CREDIT_CARD]),
                                            )
                                            ->default(function () {
                                                $journal = Journal::whereIn('type', [JournalType::BANK, JournalType::CASH, JournalType::CREDIT_CARD])->first();

                                                return $journal?->id;
                                            })
                                            ->afterStateUpdated(function (Set $set, Get $get) {
                                                $payment = new Payment;
                                                $payment->payment_type = $get('payment_type');
                                                $payment->journal_id = $get('journal_id');
                                                $payment->journal = Journal::find($get('journal_id'));
                                                $payment->computePaymentMethodLineId();

                                                $set('payment_method_line_id', $payment->payment_method_line_id);
                                                $set('partner_bank_id', null);
                                            })
                                            ->required()
                                            ->searchable()
                                            ->preload()
                                            ->live(),
                                        Select::make('payment_method_line_id')
                                            ->label(__('accounts::filament/resources/payment.form.sections.fields.payment-method'))
                                            ->relationship(
                                                name: 'paymentMethodLine',
                                                titleAttribute: 'name',
                                                modifyQueryUsing: function (Builder $query, Get $get) {
                                                    $journal = Journal::find($get('journal_id'));

                                                    if (! $journal) {
                                                        return $query->whereRaw('1 = 0');
                                                    }

                                                    $paymentMethodLineIds = $journal->getAvailablePaymentMethodLines($get('payment_type'))->pluck('id');

                                                    $query->whereIn('id', $paymentMethodLineIds);
                                                }
                                            )
                                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->display_name)
                                            ->required()
                                            ->searchable()
                                            ->preload()
                                            ->live(),
                                        Select::make('partner_bank_id')
                                            ->label(
                                                fn (Get $get) => $get('payment_type') === PaymentType::RECEIVE
                                                    ? __('accounts::filament/resources/payment.form.sections.fields.customer-bank-account')
                                                    : __('accounts::filament/resources/payment.form.sections.fields.vendor-bank-account')
                                            )
                                            ->relationship(
                                                'partnerBank',
                                                'account_number',
                                                modifyQueryUsing: fn (Builder $query, Get $get) => $query->withTrashed()->where('partner_id', $get('partner_id')),
                                            )
                                            ->getOptionLabelFromRecordUsing(function ($record): string {
                                                return $record->account_number.' - '.$record->bank->name.($record->trashed() ? ' (Deleted)' : '');
                                            })
                                            ->disableOptionWhen(function ($label) {
                                                return str_contains($label, ' (Deleted)');
                                            })
                                            ->required(function (Get $get) {
                                                return PaymentResource::computePayment($get)->require_partner_bank_account
                                                    && PaymentResource::computePayment($get)->show_partner_bank_account;
                                            })
                                            ->visible(function (Get $get) {
                                                return PaymentResource::computePayment($get)->show_partner_bank_account;
                                            })
                                            ->disabled(function (Get $get) {
                                                return PaymentResource::computePayment($get)->require_partner_bank_account;
                                            })
                                            ->searchable()
                                            ->preload(),
                                    ])
                                    ->columns(1),
                            ])
                            ->columns(2),

                        ...PaymentResource::getCustomFormFields(),
                    ])
                    ->columns(1),
            ])
            ->columns(1);
    }
}
