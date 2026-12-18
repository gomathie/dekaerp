<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Systems365\Account\Enums\CommunicationStandard;
use Systems365\Account\Enums\CommunicationType;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Filament\Resources\BankAccountResource;
use Systems365\Account\Filament\Resources\InvoiceResource;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\CreateInvoice;
use Systems365\Account\Filament\Resources\InvoiceResource\Support\InvoiceSchemaRegistry;
use Systems365\Account\Filament\Resources\JournalResource;
use Systems365\Account\Filament\Resources\PartnerResource\Schemas\AccountPartnerSchema;
use Systems365\Account\Models\FiscalPosition;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\Partner;
use Systems365\Account\Services\SaleCurrencyQuestion;
use Systems365\Account\Settings\CustomerInvoiceSettings;
use Systems365\Account\Support\DocumentCurrency;
use Systems365\Product\Support\DocumentPriceList;
use Systems365\Field\Filament\Forms\Components\ProgressStepper as FormProgressStepper;
use Systems365\Partner\Models\Partner as BasePartner;
use Systems365\Support\Filament\CompanyMembers;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FormProgressStepper::make('state')
                    ->hiddenLabel()
                    ->inline()
                    ->options(function ($record) {
                        $options = MoveState::options();

                        if ($record?->state !== MoveState::CANCEL) {
                            unset($options[MoveState::CANCEL->value]);
                        }

                        return $options;
                    })
                    ->default(MoveState::DRAFT->value)
                    ->columnSpan('full')
                    ->disabled()
                    ->live()
                    ->reactive(),

                Section::make(__('accounts::filament/resources/invoice.form.section.general.title'))
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Actions::make([
                            Action::make('payment_state')
                                ->icon(fn ($record) => $record->payment_state->getIcon())
                                ->color(fn ($record) => $record->payment_state->getColor())
                                ->visible(fn ($record) => in_array($record?->payment_state, [PaymentState::PAID, PaymentState::REVERSED]))
                                ->label(fn ($record) => $record->payment_state->getLabel())
                                ->size(Size::ExtraLarge->value),
                        ]),
                        Group::make()
                            ->schema([
                                Group::make()
                                    ->schema([
                                        Select::make('partner_id')
                                            ->label(__('accounts::filament/resources/invoice.form.section.general.fields.customer'))
                                            ->getOptionLabelFromRecordUsing(fn ($record): string => $record->name.($record->trashed() ? ' (Deleted)' : ''))
                                            ->disableOptionWhen(fn ($label) => str_contains($label, ' (Deleted)'))
                                            ->relationship(
                                                'partner',
                                                'name',
                                                fn (Builder $query) => $query->orderBy('id')->withTrashed(),
                                            )
                                            ->required()
                                            ->searchable()
                                            ->preload()
                                            /*
                                             * "+" adds a customer without leaving the invoice
                                             * (TRACE365, 2026-11-19). Only the essentials are asked;
                                             * the full contact form stays under Contacts. The
                                             * contact is stamped with the current company by
                                             * BelongsToCompany, and needs the contact create
                                             * permission like the Contacts screen.
                                             */
                                            ->createOptionForm([
                                                TextInput::make('name')
                                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.name'))
                                                    ->required()
                                                    ->maxLength(255),
                                                TextInput::make('email')
                                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.email'))
                                                    ->email()
                                                    ->maxLength(255),
                                                TextInput::make('phone')
                                                    ->label(__('partners::filament/resources/partner.form.sections.general.fields.phone'))
                                                    ->tel()
                                                    ->maxLength(255),
                                                AccountPartnerSchema::defaultCurrencyField(),
                                            ])
                                            ->createOptionAction(fn (Action $action) => $action
                                                ->visible(fn (): bool => (bool) Auth::user()?->can('create', BasePartner::class)))
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, Get $get, $state, $livewire) {
                                                $partner = $state ? Partner::find($state) : null;

                                                // The customer's own salesperson wins; a customer without
                                                // one keeps whoever is already chosen (2026-11-20).
                                                if ($partner?->user_id) {
                                                    $set('invoice_user_id', $partner->user_id);
                                                }

                                                $set('preferred_payment_method_line_id', $partner?->property_inbound_payment_method_line_id);

                                                // UF-044k (upstream #1866): no term on the customer keeps the one chosen.
                                                if ($partner?->property_payment_term_id) {
                                                    $set('invoice_payment_term_id', $partner->property_payment_term_id);
                                                }

                                                // The customer's own currency wins, with lines converted
                                                // as for a manual switch; without one, the currency
                                                // already chosen stays (TRACE365, 2026-11-23).
                                                $currencyId = DocumentCurrency::ofContact($partner?->getKey(), (int) ($get('company_id') ?: current_company_id()));
                                                $current = $get('currency_id');

                                                if ($currencyId && (int) $current !== $currencyId) {
                                                    $set('currency_id', $currencyId);

                                                    InvoiceResource::afterCurrencyUpdated($set, $get, $currencyId, $current, $livewire);
                                                }

                                                // "Change" was for the previous customer.
                                                if ($livewire instanceof CreateInvoice) {
                                                    $livewire->changingSaleCurrency = false;
                                                }

                                                // PL-D7: existing lines keep their prices until the
                                                // clerk asks. Changing the customer must not silently
                                                // rewrite a typed or already filled price.
                                                $hasPricedLines = collect($get('products') ?? [])
                                                    ->contains(fn ($line): bool => filled($line['product_id'] ?? null));

                                                if ($hasPricedLines) {
                                                    Notification::make()
                                                        ->warning()
                                                        ->title(__('accounts::filament/resources/invoice.form.notifications.customer-changed.title'))
                                                        ->body(__('accounts::filament/resources/invoice.form.notifications.customer-changed.body'))
                                                        ->send();
                                                }
                                            })
                                            ->disabled(fn ($record) => in_array($record?->state, [MoveState::POSTED, MoveState::CANCEL])),
                                        Placeholder::make('prices_from')
                                            ->hiddenLabel()
                                            ->content(fn (Get $get): string => (string) DocumentPriceList::caption(
                                                $get('company_id') ? (int) $get('company_id') : current_company_id(),
                                                $get('partner_id') ? (int) $get('partner_id') : null,
                                                $get('currency_id') ? (int) $get('currency_id') : null,
                                            ))
                                            ->visible(fn (Get $get): bool => filled(DocumentPriceList::caption(
                                                $get('company_id') ? (int) $get('company_id') : current_company_id(),
                                                $get('partner_id') ? (int) $get('partner_id') : null,
                                                $get('currency_id') ? (int) $get('currency_id') : null,
                                            ))),
                                        /*
                                         * Salesperson (user, 2026-11-20): shown next to the
                                         * customer and filled with whoever creates the invoice,
                                         * so the Sales and Invoices salesperson charts count
                                         * invoices made without an order. It used to sit empty
                                         * under "Other information" and list every user on the
                                         * installation; CompanyMembers limits it to this
                                         * company's people.
                                         */
                                        Select::make('invoice_user_id')
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.invoice.fields.sales-person'))
                                            ->relationship('invoiceUser', 'name', fn (Builder $query): Builder => CompanyMembers::scope($query))
                                            ->default(fn (): ?int => Auth::id())
                                            ->searchable()
                                            ->preload(),
                                    ]),

                                Group::make()
                                    ->schema([
                                        DatePicker::make('invoice_date')
                                            ->label(__('accounts::filament/resources/invoice.form.section.general.fields.invoice-date'))
                                            ->default(now())
                                            ->native(false)
                                            ->disabled(fn ($record) => in_array($record?->state, [MoveState::POSTED, MoveState::CANCEL])),
                                        ...QuickPaymentSchema::fields(),
                                        // Fields other plugins add (Sales: create a linked
                                        // sales order). Accounts must not reference them.
                                        ...InvoiceSchemaRegistry::renderForm('general.after'),
                                        Group::make()
                                            ->schema([
                                                DatePicker::make('invoice_date_due')
                                                    ->required()
                                                    ->default(now())
                                                    ->native(false)
                                                    ->live()
                                                    ->hidden(fn (Get $get) => $get('invoice_payment_term_id') !== null)
                                                    ->label(__('accounts::filament/resources/invoice.form.section.general.fields.due-date')),
                                                Select::make('invoice_payment_term_id')
                                                    ->relationship(
                                                        'invoicePaymentTerm',
                                                        'name',
                                                        modifyQueryUsing: fn (Builder $query, Get $get) => $query
                                                            ->withTrashed()
                                                            ->where(owned_by_company($get('company_id'))),
                                                    )
                                                    ->getOptionLabelFromRecordUsing(function ($record): string {
                                                        return $record->name.($record->trashed() ? ' (Deleted)' : '');
                                                    })
                                                    ->disableOptionWhen(function ($label) {
                                                        return str_contains($label, ' (Deleted)');
                                                    })
                                                    ->required(fn (Get $get) => $get('invoice_date_due') === null)
                                                    ->live()
                                                    ->searchable()
                                                    ->preload()
                                                    ->disabled(fn ($record) => in_array($record?->state, [MoveState::POSTED, MoveState::CANCEL]))
                                                    ->label(__('accounts::filament/resources/invoice.form.section.general.fields.payment-term')),
                                            ])
                                            ->columns(2),

                                        Group::make()
                                            ->schema([
                                                Select::make('journal_id')
                                                    ->relationship(
                                                        'journal',
                                                        'name',
                                                        modifyQueryUsing: fn (Builder $query, Get $get) => $query
                                                            ->where('type', JournalType::SALE)
                                                            ->where(owned_by_company($get('company_id'))),
                                                    )
                                                    ->searchable()
                                                    ->preload()
                                                    ->required()
                                                    ->label(__('accounts::filament/resources/invoice.form.section.general.fields.journal'))
                                                    ->createOptionForm(function ($form) {
                                                        $schema = JournalResource::form($form);

                                                        // Find and disable the type field
                                                        $components = $schema->getComponents();
                                                        foreach ($components as $component) {
                                                            InvoiceResource::disableTypeField($component);
                                                        }

                                                        return $schema;
                                                    })
                                                    ->createOptionAction(
                                                        fn (Action $action, Get $get) => $action
                                                            ->fillForm(fn () => [
                                                                'type'                     => JournalType::SALE,
                                                                'invoice_reference_type'   => CommunicationType::INVOICE,
                                                                'invoice_reference_model'  => CommunicationStandard::AUREUS,
                                                                'company_id'               => $get('company_id') ?? current_company_id(),
                                                            ])
                                                    )
                                                    ->disabled(fn ($record) => in_array($record?->state, [MoveState::POSTED, MoveState::CANCEL])),

                                                /*
                                                 * The customer's own currency (screen 3, user
                                                 * 2026-12-05): nothing to ask, and "Change" brings the
                                                 * chips back for a one-off sale in another currency.
                                                 */
                                                TextEntry::make('sale_currency_contact')
                                                    ->label(__('accounts::filament/resources/invoice.form.section.general.fields.currency'))
                                                    // "[USD] This customer's currency" on one line (user,
                                                    // 2026-12-05). Both values are escaped by Blade.
                                                    ->state(fn (Get $get): ?HtmlString => ($code = static::saleCurrencyOptions((int) ($get('company_id') ?: current_company_id()))[(int) $get('currency_id')] ?? null)
                                                        ? new HtmlString(Blade::render(
                                                            '<div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap"><x-filament::badge color="primary" size="lg">{{ $code }}</x-filament::badge><span style="font-size:.875rem;opacity:.75">{{ $note }}</span></div>',
                                                            ['code' => $code, 'note' => __('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.contact-currency')],
                                                        ))
                                                        : null)
                                                    ->visible(fn (Get $get, $livewire): bool => static::showsContactCurrency($get, $livewire))
                                                    ->hintIcon('heroicon-o-information-circle', tooltip: __('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.contact-currency-tooltip'))
                                                    ->hintAction(
                                                        Action::make('changeSaleCurrency')
                                                            ->label(__('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.change-currency'))
                                                            ->link()
                                                            ->action(function (Set $set, $livewire): void {
                                                                if (! $livewire instanceof CreateInvoice) {
                                                                    return;
                                                                }

                                                                $livewire->changeSaleCurrency();
                                                                $set('sale_currency_chip', null);
                                                            })
                                                    ),
                                                /*
                                                 * Nothing is preselected and a choice is required (screen
                                                 * 1, user 2026-12-05): with the company currency already
                                                 * chosen, a USD sale slipped through as ZMW whenever
                                                 * nobody looked. Do not bring the preselection back.
                                                 */
                                                ToggleButtons::make('sale_currency_chip')
                                                    ->label(__('accounts::filament/resources/invoice.form.section.general.fields.currency'))
                                                    // The customer's last used currency is tagged, never
                                                    // chosen (user 2026-12-05: "marked, still asked").
                                                    ->options(fn (Get $get): array => static::saleCurrencyChipOptions(
                                                        $get('partner_id') ? (int) $get('partner_id') : null,
                                                        (int) ($get('company_id') ?: current_company_id()),
                                                    ))
                                                    ->hintIcon('heroicon-o-information-circle', tooltip: __('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.chips-tooltip'))
                                                    ->inline()
                                                    ->live()
                                                    ->required()
                                                    ->validationMessages(['required' => __('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.choose-first')])
                                                    ->dehydrated(false)
                                                    // The kept rate, else the question while nothing is chosen.
                                                    ->helperText(fn (Get $get, $livewire, $record): ?string => app(SaleCurrencyQuestion::class)->keptRateText(
                                                        (int) $get('currency_id') ?: null,
                                                        static::documentCompany((int) ($get('company_id') ?: $record?->company_id ?: current_company_id())),
                                                        $record instanceof Move ? $record : null,
                                                        $livewire instanceof CreateInvoice ? [$livewire->saleCurrencyId, $livewire->saleCurrencyRate] : null,
                                                    ) ?? (blank($get('sale_currency_chip'))
                                                        ? __('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.which')
                                                        : null))
                                                    ->visible(fn (Get $get, $livewire): bool => static::showsSaleCurrencyChips($get, $livewire))
                                                    ->afterStateUpdated(function (Set $set, Get $get, $state, $livewire): void {
                                                        if (! $livewire instanceof CreateInvoice || ! $state) {
                                                            return;
                                                        }

                                                        $old = $get('currency_id');
                                                        $set('currency_id', (int) $state);
                                                        $livewire->applySaleCurrencyChoice((int) $state, null);
                                                        InvoiceResource::afterCurrencyUpdated($set, $get, (int) $state, $old, $livewire);
                                                    }),
                                                TextInput::make('sale_currency_rate_display')
                                                    ->label(__('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.rate'))
                                                    ->numeric()
                                                    ->minValue(0.000001)
                                                    ->dehydrated(false)
                                                    ->visible(function (Get $get, $livewire): bool {
                                                        if (! static::showsSaleCurrencyChips($get, $livewire)) {
                                                            return false;
                                                        }

                                                        $companyId = (int) ($get('company_id') ?: current_company_id());
                                                        $baseId = (int) static::documentCompany($companyId)?->currency_id;

                                                        return (int) $get('currency_id') !== $baseId;
                                                    })
                                                    ->afterStateUpdated(function (Get $get, $state, $livewire): void {
                                                        if ($livewire instanceof CreateInvoice && $get('currency_id')) {
                                                            $livewire->applySaleCurrencyChoice((int) $get('currency_id'), $state === null || $state === '' ? null : (float) $state);
                                                        }
                                                    }),
                                                Select::make('currency_id')
                                                    ->label(__('accounts::filament/resources/invoice.form.section.general.fields.currency'))
                                                    ->relationship(
                                                        name: 'currency',
                                                        titleAttribute: 'name',
                                                        // CR-6: only the company's permitted currencies, when it has a list.
                                                        modifyQueryUsing: fn (Builder $query, Get $get) => $query->active()->permittedFor((int) ($get('company_id') ?: current_company_id())),
                                                    )
                                                    ->required()
                                                    ->searchable()
                                                    ->preload()
                                                    ->live()
                                                    ->reactive()
                                                    // The Customer Invoices journal's currency, else the
                                                    // company's (DocumentCurrency, TRACE365 2026-11-23).
                                                    ->default(fn (): ?int => DocumentCurrency::for(null, JournalType::SALE))
                                                    // Switching currency used to change only the label: lines kept
                                                    // the old currency's prices and the summary its old symbol
                                                    // (client report, 2026-11-19).
                                                    ->afterStateUpdated(fn (Set $set, Get $get, $state, $old, $livewire) => InvoiceResource::afterCurrencyUpdated($set, $get, $state, $old, $livewire))
                                                    // The rate the person confirmed (plan #10 MC-2): without
                                                    // this line the dialog's answer was invisible once closed,
                                                    // and a later currency change dropped it silently.
                                                    ->helperText(fn (Get $get, $livewire, $record): ?string => app(SaleCurrencyQuestion::class)->keptRateText(
                                                        (int) $get('currency_id') ?: null,
                                                        static::documentCompany((int) ($get('company_id') ?: $record?->company_id ?: current_company_id())),
                                                        $record instanceof Move ? $record : null,
                                                        $livewire instanceof CreateInvoice ? [$livewire->saleCurrencyId, $livewire->saleCurrencyRate] : null,
                                                    ))
                                                    // One currency control on a new invoice of a company
                                                    // that sells in several (screen 2, user 2026-12-05):
                                                    // the chips or the customer's currency replace this
                                                    // list, which still saves what they set.
                                                    ->hidden(fn (Get $get, $livewire): bool => static::choosesSaleCurrency($get, $livewire))
                                                    ->dehydratedWhenHidden()
                                                    ->disabled(fn ($record) => in_array($record?->state, [MoveState::POSTED, MoveState::CANCEL])),
                                            ])
                                            ->columns(2),
                                    ]),
                            ])->columns(2),
                    ]),

                Tabs::make()
                    ->schema([
                        Tab::make(__('accounts::filament/resources/invoice.form.tabs.invoice-lines.title'))
                            ->icon('heroicon-o-list-bullet')
                            ->schema([
                                InvoiceResource::getProductRepeater(),

                                Livewire::make(InvoiceResource::getSummaryComponent(), function (Get $get, $record, $livewire) {
                                    $totals = InvoiceResource::calculateMoveTotals($get, $livewire);

                                    $currency = Currency::find($get('currency_id'));

                                    return [
                                        'record'     => $record,
                                        'rounding'   => $totals['rounding'],
                                        'amountTax'  => $totals['totalTax'],
                                        'subtotal'   => $totals['subtotal'],
                                        'totalTax'   => $totals['totalTax'],
                                        'grandTotal' => $totals['grandTotal'] + $totals['rounding'],
                                        'currency'   => $currency,
                                    ];
                                })
                                    ->key('invoiceSummary')
                                    ->reactive()
                                    ->visible(fn (Get $get) => $get('currency_id') && ! empty($get('products'))),
                            ]),

                        Tab::make(__('accounts::filament/resources/invoice.form.tabs.other-information.title'))
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Fieldset::make(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.invoice.title'))
                                    ->schema([
                                        TextInput::make('reference')
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.invoice.fields.customer-reference'))
                                            ->maxLength(255),
                                        Select::make('partner_bank_id')
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.invoice.fields.recipient-bank'))
                                            ->relationship(
                                                'partnerBank',
                                                'account_number',
                                                modifyQueryUsing: function (Builder $query, Get $get) {
                                                    $companyId = $get('company_id') ?? current_company_id();

                                                    $bankAccountIds = Journal::where('type', JournalType::BANK)
                                                        ->where('company_id', $companyId)
                                                        ->pluck('bank_account_id')
                                                        ->filter();

                                                    $query->whereIn('id', $bankAccountIds);
                                                }
                                            )
                                            ->getOptionLabelFromRecordUsing(function ($record): string {
                                                return $record->account_number.' - '.$record->bank->name.($record->trashed() ? ' (Deleted)' : '');
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->createOptionForm(fn (Schema $schema, Get $get) => BankAccountResource::form($schema)->fill([
                                                'partner_id' => $get('partner_id'),
                                            ]))
                                            ->disabled(fn ($record) => in_array($record?->state, [MoveState::POSTED, MoveState::CANCEL])),
                                        TextInput::make('payment_reference')
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.invoice.fields.payment-reference')),
                                        DatePicker::make('delivery_date')
                                            ->native(false)
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.invoice.fields.delivery-date'))
                                            ->disabled(fn ($record) => in_array($record?->state, [MoveState::POSTED, MoveState::CANCEL])),
                                    ])
                                    ->columns(2),

                                Fieldset::make(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.accounting.title'))
                                    ->schema([
                                        Select::make('company_id')
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.accounting.fields.company'))
                                            ->relationship('company', 'name', modifyQueryUsing: fn (Builder $query) => $query->withTrashed())
                                            ->getOptionLabelFromRecordUsing(function ($record): string {
                                                return $record->name.($record->trashed() ? ' (Deleted)' : '');
                                            })
                                            ->disableOptionWhen(function ($label) {
                                                return str_contains($label, ' (Deleted)');
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->reactive()
                                            ->default(current_company_id())
                                            ->live()
                                            ->afterStateUpdated(function (Get $get, Set $set) {
                                                $company = Company::find($get('company_id'));

                                                if ($company?->currency_id) {
                                                    $set('currency_id', $company->currency_id);
                                                }

                                                $set('journal_id', Journal::query()
                                                    ->where('type', JournalType::SALE)
                                                    ->where('company_id', $company?->id)
                                                    ->value('id'));

                                                clear_foreign_company_values($set, $get, [
                                                    'fiscal_position_id' => FiscalPosition::class,
                                                ], $company?->id);

                                                $set('partner_bank_id', null);
                                            }),
                                        Select::make('invoice_incoterm_id')
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.accounting.fields.incoterm'))
                                            ->relationship('invoiceIncoterm', 'name')
                                            ->searchable()
                                            ->preload()
                                            ->default(fn (CustomerInvoiceSettings $settings) => $settings->incoterm_id),
                                        TextInput::make('incoterm_location')
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.accounting.fields.incoterm-location')),
                                        Select::make('preferred_payment_method_line_id')
                                            ->relationship(
                                                name: 'paymentMethodLine',
                                                titleAttribute: 'name',
                                                // This company's lines only, with what the label
                                                // reads loaded once (DEKAERP-23); see forCompany().
                                                modifyQueryUsing: fn ($query, Get $get) => $query
                                                    ->forCompany($get('company_id'))
                                                    ->whereHas('paymentMethod', fn ($q) => $q->where('payment_type', PaymentType::RECEIVE))
                                                    ->with(['journal', 'paymentMethod']),
                                            )
                                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->pickerLabel())
                                            ->preload()
                                            ->searchable()
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.accounting.fields.payment-method')),
                                        Select::make('fiscal_position_id')
                                            ->relationship(
                                                'fiscalPosition',
                                                'name',
                                                modifyQueryUsing: fn (Builder $query, Get $get) => $query->where(owned_by_company($get('company_id'))),
                                            )
                                            ->preload()
                                            ->searchable()
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.accounting.fields.fiscal-position'))
                                            ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.accounting.fields.fiscal-position-tooltip'))
                                            ->disabled(fn ($record) => in_array($record?->state, [MoveState::POSTED, MoveState::CANCEL])),
                                        Select::make('invoice_cash_rounding_id')
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.accounting.fields.cash-rounding'))
                                            ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.accounting.fields.cash-rounding-tooltip'))
                                            ->relationship('invoiceCashRounding', 'name')
                                            ->searchable()
                                            ->preload()
                                            ->reactive()
                                            ->live()
                                            ->nullable()
                                            ->visible(fn (CustomerInvoiceSettings $settings) => (bool) $settings->group_cash_rounding)
                                            ->disabled(fn ($record) => in_array($record?->state, [MoveState::POSTED, MoveState::CANCEL])),
                                        Toggle::make('checked')
                                            ->inline(false)
                                            ->label(__('accounts::filament/resources/invoice.form.tabs.other-information.fieldset.accounting.fields.checked')),
                                    ])
                                    ->columns(2),
                            ])
                            ->columns(2),

                        Tab::make(__('accounts::filament/resources/invoice.form.tabs.term-and-conditions.title'))
                            ->icon('heroicon-o-clipboard-document-list')
                            ->schema([
                                RichEditor::make('narration')
                                    ->hiddenLabel(),
                            ]),
                    ]),

                Section::make()
                    ->schema(InvoiceResource::getCustomFormFields())
                    ->columns(2),
            ])
            ->columns(1);
    }

    /**
     * A new customer invoice of a company that sells in several currencies
     * (user 2026-12-05): the chips or the customer's currency stand in for
     * the Currency list. Credit notes and bills keep the list. The rule is
     * SaleCurrencyQuestion::sellsInSeveralCurrencies().
     */
    public static function choosesSaleCurrency(Get $get, mixed $livewire): bool
    {
        if (! static::isNewCustomerInvoice($livewire)) {
            return false;
        }

        $companyId = (int) ($get('company_id') ?: current_company_id());

        return once(fn (): bool => app(SaleCurrencyQuestion::class)->sellsInSeveralCurrencies($companyId));
    }

    /**
     * Plan 10 D2: chips on a new customer invoice, while the customer has no
     * default currency or the person pressed "Change". The rule is
     * SaleCurrencyQuestion::shownAsChips().
     */
    public static function showsSaleCurrencyChips(Get $get, mixed $livewire): bool
    {
        if (! static::isNewCustomerInvoice($livewire)) {
            return false;
        }

        return static::chipsShownFor(
            $get('partner_id') ? (int) $get('partner_id') : null,
            (int) ($get('company_id') ?: current_company_id()),
            $livewire->changingSaleCurrency,
        );
    }

    /** Screen 3: "USD, this customer's currency, Change". */
    public static function showsContactCurrency(Get $get, mixed $livewire): bool
    {
        if (! static::isNewCustomerInvoice($livewire) || $livewire->changingSaleCurrency) {
            return false;
        }

        $partnerId = $get('partner_id') ? (int) $get('partner_id') : null;
        $companyId = (int) ($get('company_id') ?: current_company_id());

        return once(fn (): bool => app(SaleCurrencyQuestion::class)->contactCurrency($partnerId, $companyId) !== null);
    }

    protected static function isNewCustomerInvoice(mixed $livewire): bool
    {
        return $livewire instanceof CreateInvoice && ! str_contains($livewire::getResource(), 'CreditNote');
    }

    /**
     * Read once per request. Filament evaluates visibility several times per
     * render, and each evaluation re-read the contact and the permitted
     * currencies (Sentry DEKAERP-2D, 2026-11-30). A Livewire update is a new
     * request, so a changed customer or company is read again.
     */
    protected static function chipsShownFor(?int $partnerId, int $companyId, bool $changing): bool
    {
        return once(fn (): bool => app(SaleCurrencyQuestion::class)->shownAsChips($partnerId, $companyId, $changing));
    }

    /**
     * The chips, with the customer's last used currency tagged "USD · last
     * used". Read once per request (Sentry DEKAERP-2D).
     *
     * @return array<int, string>
     */
    protected static function saleCurrencyChipOptions(?int $partnerId, int $companyId): array
    {
        $options = static::saleCurrencyOptions($companyId);
        $lastUsed = once(fn (): ?int => app(SaleCurrencyQuestion::class)->lastUsedCurrency($partnerId, $companyId));

        if ($lastUsed !== null && isset($options[$lastUsed])) {
            $options[$lastUsed] = __('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.last-used', ['currency' => $options[$lastUsed]]);
        }

        return $options;
    }

    /**
     * The currency chips, read once per request (Sentry DEKAERP-2D). Only
     * the form caches it: SaleCurrencyQuestion::options() itself stays
     * uncached, because choice() validates against a fresh list.
     *
     * @return array<int, string>
     */
    protected static function saleCurrencyOptions(int $companyId): array
    {
        return once(fn (): array => app(SaleCurrencyQuestion::class)->options($companyId));
    }

    /**
     * The document's company with its currency, read once per request for the
     * same reason: two helper texts and a visibility check each re-queried
     * the company and its currency on every evaluation (Sentry DEKAERP-2D).
     */
    protected static function documentCompany(int $companyId): ?Company
    {
        return once(fn (): ?Company => $companyId ? Company::withoutGlobalScopes()->with('currency')->find($companyId) : null);
    }
}
