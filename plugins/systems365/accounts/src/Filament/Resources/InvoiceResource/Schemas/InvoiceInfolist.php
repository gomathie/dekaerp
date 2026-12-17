<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Filament\Resources\InvoiceResource;
use Systems365\Account\Filament\Resources\InvoiceResource\Support\InvoiceSchemaRegistry;
use Systems365\Account\Models\InvoiceFollowUp;
use Systems365\Account\Services\InvoiceFollowUps;
use Systems365\Account\Support\InvoiceNextStep;
use Systems365\Field\Filament\Infolists\Components\ProgressStepper as InfolistProgressStepper;
use Systems365\Product\Settings\ProductSettings;
use Systems365\Product\Support\DocumentPriceList;
use Systems365\Support\Filament\Infolists\Components\RepeatableEntry;
use Systems365\Support\Filament\Infolists\Components\Repeater\TableColumn as InfolistTableColumn;

class InvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                InfolistProgressStepper::make('state')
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
                    ->columnSpan('full'),

                Section::make()
                    ->schema([
                        TextEntry::make('payment_state')
                            ->badge(),
                        // Invoice parity plan IZ-2/IZ-3 (user, 2026-12-11, from Zoho
                        // Books): where a customer invoice stands and what
                        // to do next, worded by InvoiceNextStep only.
                        TextEntry::make('next_step_status')
                            ->hiddenLabel()
                            ->badge()
                            ->state(fn ($record): ?string => InvoiceNextStep::for($record)['status'] ?? null)
                            ->color(fn ($record): string => InvoiceNextStep::for($record)['color'] ?? 'gray')
                            ->visible(fn ($record): bool => filled(InvoiceNextStep::for($record)['status'] ?? null)),
                        TextEntry::make('next_step_message')
                            ->hiddenLabel()
                            ->icon('heroicon-o-sparkles')
                            ->iconColor('primary')
                            ->state(fn ($record): ?string => InvoiceNextStep::for($record)['message'] ?? null)
                            ->visible(fn ($record): bool => filled(InvoiceNextStep::for($record)['message'] ?? null)),
                        // IZ-5: what the customer promised, and whether
                        // automatic reminders are stopped for this invoice.
                        TextEntry::make('expected_payment')
                            ->hiddenLabel()
                            ->icon('heroicon-o-calendar-days')
                            ->state(function ($record): ?string {
                                $followUp = InvoiceFollowUp::forMove($record);

                                if (! $followUp?->expected_payment_date) {
                                    return null;
                                }

                                return trim(__('accounts::filament/resources/invoice/actions/follow-up.expected-on', [
                                    'date' => $followUp->expected_payment_date->translatedFormat('j M Y'),
                                ]).' '.(string) $followUp->expected_payment_note);
                            })
                            ->visible(fn ($record): bool => (bool) InvoiceFollowUp::forMove($record)?->expected_payment_date),
                        TextEntry::make('reminders_stopped')
                            ->hiddenLabel()
                            ->badge()
                            ->color('warning')
                            ->state(fn (): string => __('accounts::filament/resources/invoice/actions/follow-up.stopped-badge'))
                            ->visible(fn ($record): bool => InvoiceFollowUps::remindersStopped($record)),
                    ])
                    ->compact(),

                Section::make(__('accounts::filament/resources/invoice.infolist.section.general.title'))
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Grid::make()
                            ->schema([
                                TextEntry::make('name')
                                    ->placeholder('-')
                                    ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.customer-invoice'))
                                    ->icon('heroicon-o-document')
                                    ->weight('bold')
                                    ->size(TextSize::Large),
                            ])
                            ->columns(2),

                        Grid::make()
                            ->schema([
                                Group::make()
                                    ->schema([
                                        TextEntry::make('partner.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.customer'))
                                            ->visible(fn ($record) => $record->partner_id !== null)
                                            ->icon('heroicon-o-user'),
                                        TextEntry::make('invoice_partner_display_name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.customer'))
                                            ->visible(fn ($record) => $record->partner_id === null)
                                            ->icon('heroicon-o-user'),
                                        TextEntry::make('priceList.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.price-list'))
                                            ->visible(fn ($record): bool => filled($record?->price_list_id) || filled(DocumentPriceList::caption(
                                                $record?->company_id ? (int) $record->company_id : null,
                                                $record?->partner_id ? (int) $record->partner_id : null,
                                                $record?->currency_id ? (int) $record->currency_id : null,
                                            )))
                                            ->state(fn ($record): ?string => $record?->priceList?->name
                                                ?: DocumentPriceList::caption(
                                                    $record?->company_id ? (int) $record->company_id : null,
                                                    $record?->partner_id ? (int) $record->partner_id : null,
                                                    $record?->currency_id ? (int) $record->currency_id : null,
                                                )),
                                        ...InvoiceSchemaRegistry::renderInfolist('general.after'),
                                    ]),

                                Group::make()
                                    ->schema([
                                        TextEntry::make('invoice_date')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.invoice-date'))
                                            ->icon('heroicon-o-calendar')
                                            ->date(),
                                        TextEntry::make('invoice_date_due')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.due-date'))
                                            ->icon('heroicon-o-clock')
                                            ->hidden(fn ($record) => $record->invoice_payment_term_id !== null)
                                            ->date(),
                                        TextEntry::make('invoicePaymentTerm.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.payment-term'))
                                            ->hidden(fn ($record) => $record->invoice_payment_term_id === null)
                                            ->icon('heroicon-o-calendar-days'),
                                        Grid::make()
                                            ->schema([
                                                TextEntry::make('journal.name')
                                                    ->placeholder('-')
                                                    ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.journal'))
                                                    ->icon('heroicon-o-book-open'),
                                                TextEntry::make('currency.name')
                                                    ->placeholder('-')
                                                    ->label(__('accounts::filament/resources/invoice.infolist.section.general.entries.currency'))
                                                    ->icon('heroicon-o-banknotes'),
                                            ]),
                                    ])
                                    ->columns(1),
                            ])
                            ->columns(2),
                    ]),

                Tabs::make()
                    ->columnSpan('full')
                    ->tabs([
                        Tab::make(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.title'))
                            ->icon('heroicon-o-list-bullet')
                            ->schema([
                                RepeatableEntry::make('invoiceLines')
                                    ->hiddenLabel()
                                    ->columnManager()
                                    ->live()
                                    ->table([
                                        InfolistTableColumn::make('name')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.product')),
                                        InfolistTableColumn::make('quantity')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.quantity')),
                                        InfolistTableColumn::make('uom')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.unit'))
                                            ->visible(fn (ProductSettings $settings) => $settings->enable_uom),
                                        InfolistTableColumn::make('price_unit')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.unit-price')),
                                        InfolistTableColumn::make('discount')
                                            ->alignCenter()
                                            ->toggleable(isToggledHiddenByDefault: true)
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.discount-percentage')),
                                        InfolistTableColumn::make('taxes')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.taxes')),
                                        InfolistTableColumn::make('price_subtotal')
                                            ->alignCenter()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.invoice-lines.repeater.products.entries.sub-total')),
                                    ])
                                    ->schema([
                                        TextEntry::make('name')
                                            ->placeholder('-'),
                                        TextEntry::make('quantity')
                                            ->placeholder('-'),
                                        TextEntry::make('uom')
                                            ->placeholder('-')
                                            ->formatStateUsing(fn ($state) => $state['name'])
                                            ->visible(fn (ProductSettings $settings) => $settings->enable_uom),
                                        TextEntry::make('price_unit')
                                            ->placeholder('-')
                                            ->money(fn ($record) => $record->currency?->name),
                                        TextEntry::make('discount')
                                            ->placeholder('-')
                                            ->suffix('%'),
                                        TextEntry::make('taxes')
                                            ->badge()
                                            ->state(function ($record): array {
                                                return $record->taxes->map(fn ($tax) => [
                                                    'name' => $tax->name,
                                                ])->toArray();
                                            })

                                            ->formatStateUsing(fn ($state) => $state['name'])
                                            ->placeholder('-')
                                            ->weight(FontWeight::Bold),
                                        TextEntry::make('price_subtotal')
                                            ->placeholder('-')
                                            ->money(fn ($record) => $record->currency?->name),
                                    ])->columns(5),

                                Livewire::make(InvoiceResource::getSummaryComponent(), function ($record) {
                                    $rounding = $record->roundingLines->sum('balance');

                                    return [
                                        'currency'   => $record->currency,
                                        'subtotal'   => $record->amount_untaxed ?? 0,
                                        'totalTax'   => $record->amount_tax ?? 0,
                                        'amountTax'  => $record->amount_tax ?? 0,
                                        'grandTotal' => $record->amount_total ?? 0,
                                        'rounding'   => $rounding,
                                    ];
                                }),
                            ]),

                        Tab::make(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.title'))
                            ->icon('heroicon-o-list-bullet')
                            ->schema([
                                RepeatableEntry::make('lines')
                                    ->hiddenLabel()
                                    ->columnManager()
                                    ->live()
                                    ->table([
                                        InfolistTableColumn::make('account')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.account')),
                                        InfolistTableColumn::make('partner')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.partner')),
                                        InfolistTableColumn::make('name')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.label')),
                                        InfolistTableColumn::make('currency')
                                            ->alignCenter()
                                            ->toggleable(isToggledHiddenByDefault: true)
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.currency')),
                                        InfolistTableColumn::make('date_maturity')
                                            ->alignCenter()
                                            ->toggleable(isToggledHiddenByDefault: true)
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.due-date')),
                                        InfolistTableColumn::make('taxes')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.taxes')),
                                        InfolistTableColumn::make('debit')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.debit')),
                                        InfolistTableColumn::make('credit')
                                            ->alignCenter()
                                            ->toggleable()
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.journal-items.repeater.entries.credit')),
                                    ])
                                    ->schema([
                                        TextEntry::make('account')
                                            ->placeholder('-')
                                            ->formatStateUsing(fn ($state) => $state['name'] ?? '-'),
                                        TextEntry::make('partner')
                                            ->placeholder('-')
                                            ->formatStateUsing(fn ($state) => $state ? ($state['name'] ?? '-') : '-'),
                                        TextEntry::make('name')
                                            ->placeholder('-'),
                                        TextEntry::make('currency')
                                            ->placeholder('-')
                                            ->formatStateUsing(fn ($state) => $state['name'] ?? '-'),
                                        TextEntry::make('date_maturity')
                                            ->placeholder('-')
                                            ->date(),
                                        TextEntry::make('taxes')
                                            ->badge()
                                            ->state(function ($record): array {
                                                return $record->taxes->map(fn ($tax) => [
                                                    'name' => $tax->name,
                                                ])->toArray();
                                            })
                                            ->formatStateUsing(fn ($state) => $state['name'] ?? '-')
                                            ->placeholder('-')
                                            ->weight(FontWeight::Bold),
                                        TextEntry::make('debit')
                                            ->placeholder('-')
                                            ->money(fn ($record) => $record->currency?->name),
                                        TextEntry::make('credit')
                                            ->placeholder('-')
                                            ->money(fn ($record) => $record->currency?->name),
                                    ])->columns(5),
                            ]),

                        Tab::make(__('accounts::filament/resources/invoice.infolist.tabs.other-information.title'))
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Fieldset::make(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.title'))
                                    ->schema([
                                        TextEntry::make('reference')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.entries.customer-reference')),
                                        TextEntry::make('invoiceUser.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.entries.sales-person')),
                                        TextEntry::make('partnerBank.account_number')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.entries.recipient-bank')),
                                        TextEntry::make('payment_reference')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.entries.payment-reference')),
                                        TextEntry::make('delivery_date')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.invoice.entries.delivery-date'))
                                            ->date(),
                                    ])
                                    ->columns(2),

                                Fieldset::make(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.title'))
                                    ->schema([
                                        TextEntry::make('company.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.company')),
                                        TextEntry::make('invoiceIncoterm.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.incoterm')),
                                        TextEntry::make('incoterm_location')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.incoterm-location')),
                                        TextEntry::make('fiscalPosition.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.fiscal-position')),
                                        TextEntry::make('cashRounding.name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.cash-rounding')),
                                        TextEntry::make('paymentMethodLine.display_name')
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.payment-method')),
                                        IconEntry::make('auto_post')
                                            ->boolean()
                                            ->placeholder('-')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.auto-post')),
                                        IconEntry::make('checked')
                                            ->label(__('accounts::filament/resources/invoice.infolist.tabs.other-information.fieldset.accounting.entries.checked'))
                                            ->boolean(),
                                    ])
                                    ->columns(2),
                            ])
                            ->columns(2),

                        Tab::make(__('accounts::filament/resources/invoice.infolist.tabs.term-and-conditions.title'))
                            ->icon('heroicon-o-clipboard-document-list')
                            ->schema([
                                TextEntry::make('narration')
                                    ->html()
                                    ->hiddenLabel(),
                            ]),
                    ]),

                Section::make()
                    ->schema(InvoiceResource::getCustomInfolistEntries())
                    ->columns(2),
            ]);
    }
}
