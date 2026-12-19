<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Account\Models\PaymentTerm;
use Systems365\Account\Services\SaleCurrencyQuestion;
use Systems365\Account\Support\DocumentCurrency;
use Systems365\Product\Support\DocumentPriceList;
use Systems365\Field\Filament\Forms\Components\ProgressStepper as FormProgressStepper;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\CreateQuotation;
use Systems365\Sale\Livewire\QuotationSummary;
use Systems365\Sale\Models\Order;
use Systems365\Sale\Models\Partner;
use Systems365\Sale\Settings\PriceSettings;
use Systems365\Sale\Settings\QuotationAndOrderSettings;
use Systems365\Support\Filament\CompanyMembers;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;

class QuotationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FormProgressStepper::make('state')
                    ->hiddenLabel()
                    ->inline()
                    ->options(function ($record) {
                        $options = OrderState::options();

                        if ($record == null) {
                            unset($options[OrderState::CANCEL->value]);
                        } else {
                            if ($record->state !== OrderState::CANCEL) {
                                unset($options[OrderState::CANCEL->value]);
                            } else {
                                unset($options[OrderState::SALE->value]);
                            }
                        }

                        return $options;
                    })
                    ->default(OrderState::DRAFT->value)
                    ->disabled()
                    ->live()
                    ->reactive(),
                Section::make(__('sales::filament/clusters/orders/resources/quotation.form.section.general.title'))
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Group::make()
                            ->schema([
                                Group::make()
                                    ->schema([
                                        Select::make('partner_id')
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.section.general.fields.customer'))
                                            ->relationship(
                                                'partner',
                                                'name',
                                                modifyQueryUsing: fn (Builder $query) => $query->orderBy('id')->withTrashed()
                                            )
                                            ->searchable()
                                            ->preload()
                                            ->required()
                                            ->createOptionForm(fn (Schema $schema) => CustomerResource::form($schema))
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, Get $get, $state, $livewire): void {
                                                $partner = $state ? Partner::find($state) : null;

                                                // UF-044k (upstream #1866): a customer with no salesperson or
                                                // payment term of its own keeps the ones already chosen; the
                                                // required term was emptied and the save then refused.
                                                if ($partner?->user?->id) {
                                                    $set('user_id', $partner->user->id);
                                                }

                                                if ($partner?->propertyPaymentTerm?->id) {
                                                    $set('payment_term_id', $partner->propertyPaymentTerm->id);
                                                }
                                                // A newly created customer's usable currency follows the same rule as invoices.
                                                $currencyId = DocumentCurrency::ofContact($partner?->getKey(), (int) ($get('company_id') ?: current_company_id()));
                                                $current = $get('currency_id');
                                                if ($currencyId && (int) $current !== $currencyId) {
                                                    $set('currency_id', $currencyId);
                                                    QuotationResource::afterCurrencyUpdated($set, $get, $currencyId, $current, $livewire);
                                                }

                                                // PL-D7: existing lines keep their prices until Apply.
                                                $hasPricedLines = collect($get('products') ?? [])
                                                    ->contains(fn ($line): bool => filled($line['product_id'] ?? null));

                                                if ($hasPricedLines) {
                                                    Notification::make()
                                                        ->warning()
                                                        ->title(__('sales::filament/clusters/orders/resources/quotation.form.notifications.customer-changed.title'))
                                                        ->body(__('sales::filament/clusters/orders/resources/quotation.form.notifications.customer-changed.body'))
                                                        ->send();
                                                }
                                            })
                                            ->disabled(fn ($record): bool => $record?->locked || in_array($record?->state, [OrderState::SALE, OrderState::CANCEL]))
                                            ->columnSpan(1)
                                            ->getOptionLabelFromRecordUsing(fn ($record): string => $record->name.($record->trashed() ? ' (Deleted)' : ''))
                                            ->disableOptionWhen(fn ($label) => str_contains($label, ' (Deleted)')),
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
                                    ]),
                                DatePicker::make('validity_date')
                                    ->label(__('sales::filament/clusters/orders/resources/quotation.form.section.general.fields.expiration'))
                                    ->native(false)
                                    ->default(fn (QuotationAndOrderSettings $settings) => now()->addDays($settings->default_quotation_validity))
                                    // UF-043e (upstream #1718): shown on edit too, so the
                                    // expiry can be moved; required only on create, so an
                                    // older quotation without one still saves.
                                    ->required(fn ($record): bool => $record === null)
                                    ->disabled(fn ($record): bool => $record?->locked || in_array($record?->state, [OrderState::SALE, OrderState::CANCEL])),
                                DatePicker::make('date_order')
                                    ->label(function ($record) {
                                        return $record?->state == OrderState::SALE
                                            ? __('sales::filament/clusters/orders/resources/quotation.form.section.general.fields.order-date')
                                            : __('sales::filament/clusters/orders/resources/quotation.form.section.general.fields.quotation-date');
                                    })
                                    ->default(now())
                                    ->native(false)
                                    ->required()
                                    ->disabled(fn ($record): bool => $record?->locked || in_array($record?->state, [OrderState::SALE, OrderState::CANCEL])),
                                Select::make('payment_term_id')
                                    ->label(__('sales::filament/clusters/orders/resources/quotation.form.section.general.fields.payment-term'))
                                    ->relationship(
                                        'paymentTerm',
                                        'name',
                                        modifyQueryUsing: fn (Builder $query, Get $get) => $query->where(owned_by_company($get('company_id'))),
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpan(1),
                            ])->columns(2),
                    ]),
                Tabs::make()
                    ->schema([
                        Tab::make(__('sales::filament/clusters/orders/resources/quotation.form.tabs.order-line.title'))
                            ->icon('heroicon-o-list-bullet')
                            ->schema([
                                QuotationResource::getProductRepeater(),
                                Livewire::make(QuotationSummary::class, function (Get $get, PriceSettings $settings, $livewire) {
                                    $totals = QuotationResource::calculateQuotationTotals($get, $livewire);

                                    return [
                                        'currency'         => Currency::find($get('currency_id')),
                                        'enableMargin'     => $settings->enable_margin,
                                        'subtotal'         => $totals['subtotal'],
                                        'totalTax'         => $totals['totalTax'],
                                        'grandTotal'       => $totals['grandTotal'],
                                        'margin'           => $totals['margin'],
                                        'marginPercentage' => $totals['marginPercentage'],
                                    ];
                                })
                                    ->key('quotationSummary')
                                    ->reactive()
                                    ->visible(fn (Get $get) => $get('currency_id') && ! empty($get('products'))),
                            ]),
                        Tab::make(__('Optional Products'))
                            ->hidden(fn ($record) => $record && ! in_array($record->state, [OrderState::DRAFT, OrderState::SENT]))
                            ->icon('heroicon-o-arrow-path-rounded-square')
                            ->schema(function (Set $set, Get $get) {
                                return [
                                    QuotationResource::getOptionalProductRepeater($get, $set),
                                ];
                            }),
                        Tab::make(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.title'))
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Fieldset::make(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.sales.title'))
                                    ->schema([
                                        Select::make('user_id')
                                            ->relationship('user', 'name', fn ($query) => CompanyMembers::scope($query))
                                            ->searchable()
                                            ->preload()
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.sales.fields.sales-person')),
                                        TextInput::make('client_order_ref')
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.sales.fields.customer-reference')),
                                        Select::make('sales_order_tags')
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.sales.fields.tags'))
                                            ->relationship('tags', 'name')
                                            ->multiple()
                                            ->searchable()
                                            ->preload(),
                                    ]),
                                Fieldset::make(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.shipping.title'))
                                    ->schema([
                                        Select::make('warehouse_id')
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.shipping.fields.warehouse'))
                                            ->relationship(
                                                'warehouse',
                                                'name',
                                                modifyQueryUsing: fn (Builder $query, Get $get) => $query->where(
                                                    'company_id',
                                                    $get('company_id') ?? current_company_id(),
                                                )->orderBy('id'),
                                            )
                                            ->default(fn (Get $get): ?int => QuotationResource::getDefaultWarehouseId(
                                                $get('company_id') ?? current_company_id()
                                            ))
                                            ->searchable()
                                            ->preload()
                                            ->disabled(fn ($record) => in_array($record?->state, [OrderState::SALE, OrderState::CANCEL]))
                                            ->live()
                                            ->visible(fn (): bool => QuotationResource::canUseInventoryWarehouses()),
                                        DatePicker::make('commitment_date')
                                            ->disabled(fn ($record) => in_array($record?->state, [OrderState::CANCEL]))
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.shipping.fields.commitment-date'))
                                            ->native(false),
                                    ]),
                                Fieldset::make(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.tracking.title'))
                                    ->schema([
                                        TextInput::make('origin')
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.tracking.fields.source-document'))
                                            ->maxLength(255),
                                        Select::make('campaign_id')
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.tracking.fields.campaign'))
                                            ->relationship('campaign', 'name')
                                            ->searchable()
                                            ->preload(),
                                        Select::make('medium_id')
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.tracking.fields.medium'))
                                            ->relationship('medium', 'name')
                                            ->searchable()
                                            ->preload(),
                                        Select::make('utm_source_id')
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.tracking.fields.source'))
                                            ->relationship('utmSource', 'name')
                                            ->searchable()
                                            ->preload(),
                                    ]),
                                Fieldset::make(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.additional-information.title'))
                                    ->schema([
                                        Select::make('company_id')
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.additional-information.fields.company'))
                                            ->relationship('company', 'name', modifyQueryUsing: fn (Builder $query) => $query->withTrashed())
                                            ->getOptionLabelFromRecordUsing(function ($record): string {
                                                return $record->name.($record->trashed() ? ' (Deleted)' : '');
                                            })
                                            ->disableOptionWhen(function ($label) {
                                                return str_contains($label, ' (Deleted)');
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, Get $get, ?int $state): void {
                                                $companyId = $state ?? current_company_id();

                                                $set('currency_id', Company::find($state)?->currency_id);
                                                $set('warehouse_id', QuotationResource::getDefaultWarehouseId($companyId));

                                                clear_foreign_company_values($set, $get, [
                                                    'payment_term_id' => PaymentTerm::class,
                                                ], $companyId);
                                            })
                                            ->reactive()
                                            ->default(current_company_id()),
                                        Select::make('currency_id')
                                            ->label(__('sales::filament/clusters/orders/resources/quotation.form.tabs.other-information.fieldset.additional-information.fields.currency'))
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
                                            ->default(current_company()?->currency_id)
                                            // Same as invoices (v1.12.2): switching currency converts
                                            // every line at the company's rate, or warns when no rate
                                            // exists instead of silently keeping the old figures.
                                            ->afterStateUpdated(fn (Set $set, Get $get, $state, $old, $livewire) => QuotationResource::afterCurrencyUpdated($set, $get, $state, $old, $livewire))
                                            // The rate confirmed for this sale (plan #10 MC-2b), as on
                                            // invoices: visible once the dialog is closed, and it says
                                            // so when a currency change has dropped it.
                                            ->helperText(fn (Get $get, $livewire, $record): ?string => app(SaleCurrencyQuestion::class)->keptRateText(
                                                (int) $get('currency_id') ?: null,
                                                Company::withoutGlobalScopes()->with('currency')->find($get('company_id') ?: $record?->company_id ?: current_company_id()),
                                                $record instanceof Order ? $record : null,
                                                $livewire instanceof CreateQuotation ? [$livewire->saleCurrencyId, $livewire->saleCurrencyRate] : null,
                                                'currency_rate',
                                            )),
                                        ...QuotationResource::getCustomFormFields(),
                                    ]),
                            ]),
                        Tab::make(__('sales::filament/clusters/orders/resources/quotation.form.tabs.term-and-conditions.title'))
                            ->icon('heroicon-o-clipboard-document-list')
                            ->schema([
                                RichEditor::make('note')
                                    ->hiddenLabel(),
                            ]),
                    ]),
            ])
            ->columns(1);
    }
}
