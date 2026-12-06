<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Pages;

use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Filament\Resources\InvoiceResource;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\RecordSeveralAction;
use Systems365\Account\Models\CompanySetting;
use Systems365\Account\Services\InvoiceReminders;
use Systems365\Account\Services\QuickPayment;
use Systems365\Support\Services\CompanyContext;
use Systems365\TableViews\Filament\Components\PresetView;
use Systems365\TableViews\Filament\Concerns\HasTableViews;

class ListInvoices extends ListRecords
{
    use HasTableViews;

    protected static string $resource = InvoiceResource::class;

    public function getPresetTableViews(): array
    {
        return [
            'draft' => PresetView::make(__('accounts::filament/resources/invoice/pages/list-invoice.tabs.draft'))
                ->favorite()
                ->icon('heroicon-s-stop')
                ->modifyQueryUsing($draft = fn (Builder $query) => $query->where('state', MoveState::DRAFT))
                ->badge(fn (): ?int => $this->presetCount($draft)),
            'posted' => PresetView::make(__('accounts::filament/resources/invoice/pages/list-invoice.tabs.posted'))
                ->favorite()
                ->icon('heroicon-s-play')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('state', MoveState::POSTED)),
            'cancelled' => PresetView::make(__('accounts::filament/resources/invoice/pages/list-invoice.tabs.cancelled'))
                ->favorite()
                ->icon('heroicon-s-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('state', MoveState::CANCEL)),
            'not_secured' => PresetView::make(__('accounts::filament/resources/invoice/pages/list-invoice.tabs.not-secured'))
                ->favorite()
                ->icon('heroicon-s-shield-exclamation')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('inalterable_hash')),
            'to_check' => PresetView::make(__('accounts::filament/resources/invoice/pages/list-invoice.tabs.to-check'))
                ->icon('heroicon-s-check-badge')
                ->modifyQueryUsing(function (Builder $query) {
                    $query->whereNot('state', MoveState::DRAFT)
                        ->where('checked', false);
                }),
            'to_pay' => PresetView::make(__('accounts::filament/resources/invoice/pages/list-invoice.tabs.to-pay'))
                ->favorite()
                ->icon('heroicon-s-banknotes')
                ->modifyQueryUsing($toPay = fn (Builder $query) => $query->where('state', MoveState::POSTED)
                    ->whereIn('payment_state', [
                        PaymentState::NOT_PAID,
                        PaymentState::PARTIAL,
                    ]))
                ->badge(fn (): ?int => $this->presetCount($toPay)),
            'unpaid' => PresetView::make(__('accounts::filament/resources/invoice/pages/list-invoice.tabs.unpaid'))
                ->icon('heroicon-s-banknotes')
                ->modifyQueryUsing(function (Builder $query) {
                    $query->where('state', MoveState::POSTED)
                        ->where('amount_residual', '>', 0)
                        ->whereNotIn('payment_state', [
                            PaymentState::PAID,
                            PaymentState::IN_PAYMENT,
                        ]);
                }),
            'in_payment' => PresetView::make(__('accounts::filament/resources/invoice/pages/list-invoice.tabs.in-payment'))
                ->icon('heroicon-s-banknotes')
                ->modifyQueryUsing(function (Builder $query) {
                    $query->where('state', MoveState::POSTED)
                        ->where('payment_state', PaymentState::IN_PAYMENT);
                }),
            'overdue' => PresetView::make(__('accounts::filament/resources/invoice/pages/list-invoice.tabs.overdue'))
                ->icon('heroicon-s-banknotes')
                // Partly paid counts too (dashboard plan DB-2, 2026-11-23):
                // the journal card's "Late" opens this view and counts them,
                // so the list showed fewer invoices than the card said.
                ->modifyQueryUsing($overdue = fn (Builder $query) => $query->where('state', MoveState::POSTED)
                    ->whereIn('payment_state', [PaymentState::NOT_PAID, PaymentState::PARTIAL])
                    ->where('invoice_date_due', '<', today()))
                ->favorite()
                ->badge(fn (): ?int => $this->presetCount($overdue))
                ->badgeColor('danger'),
        ];
    }

    /**
     * How many documents a tab holds, shown on the tab (TRACE365 reference
     * lists, 2026-11-23, plan #9 R-9). The same condition the tab applies,
     * on the resource's own scoped query, so the count matches the list.
     * Empty tabs show no badge.
     */
    protected function presetCount(Closure $condition): ?int
    {
        $query = static::getResource()::getEloquentQuery();

        $condition($query);

        return $query->count() ?: null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('automaticReminders')
                ->label(__(InvoiceReminders::LANG.'.automatic'))
                ->icon('heroicon-o-clock')
                ->color('gray')
                ->visible(fn (): bool => $this->recordsCustomerInvoices()
                    && count(app(CompanyContext::class)->activeIds()) === 1
                    && InvoiceReminders::mayConfigure(auth()->user(), (int) current_company_id()))
                ->fillForm(function (): array {
                    $setting = CompanySetting::forCompany((int) current_company_id());

                    return ['enabled' => $setting->invoice_reminders_enabled, 'days' => $setting->invoice_reminder_days];
                })
                ->schema([
                    Toggle::make('enabled')->label(__(InvoiceReminders::LANG.'.enabled'))
                        ->helperText(__(InvoiceReminders::LANG.'.automatic-help')),
                    TextInput::make('days')->label(__(InvoiceReminders::LANG.'.days'))
                        ->integer()->minValue(1)->maxValue(365)->required(),
                ])
                ->action(function (array $data): void {
                    try {
                        app(InvoiceReminders::class)->configure((int) current_company_id(), (bool) $data['enabled'], (int) $data['days']);
                    } catch (ValidationException $exception) {
                        // Authority can be revoked after opening the dialog; show that refusal too.
                        Notification::make()->danger()->title($exception->getMessage())->send();
                        throw $exception;
                    }
                    Notification::make()->success()->title(__(InvoiceReminders::LANG.'.settings-saved'))->send();
                }),
            // Customer invoices only (U95). Bills replace this method, and
            // credit notes and refunds reuse the page but are not invoices.
            RecordSeveralAction::make()
                ->visible(fn (): bool => $this->recordsCustomerInvoices() && QuickPayment::mayRecordPayment()),
            // "New direct sale" (user, 2026-11-22): the same invoice form,
            // opened with the walk-in customer, "Paid now" and (with Sales)
            // the order and delivery boxes already set.
            Action::make('newDirectSale')
                ->label(__('accounts::filament/resources/invoice/pages/create-invoice.direct-sale.button'))
                ->icon('heroicon-o-banknotes')
                ->color('gray')
                ->visible(fn (): bool => static::offersDirectSale() && static::getResource()::canCreate())
                ->url(fn (): string => static::getResource()::getUrl('create', ['direct_sale' => 1])),
            CreateAction::make()
                ->icon('heroicon-o-plus-circle'),
        ];
    }

    /**
     * Customer invoices only: credit notes and refunds reuse this list, and a
     * direct sale is never one of those.
     */
    public function recordsCustomerInvoices(): bool
    {
        $resource = static::getResource();

        return str_contains($resource, 'InvoiceResource')
            && ! str_contains($resource, 'CreditNote')
            && ! str_contains($resource, 'Refund')
            && ! str_contains($resource, 'Bill');
    }

    protected static function offersDirectSale(): bool
    {
        $create = static::getResource()::getPages()['create'] ?? null;

        return $create !== null && is_a($create->getPage(), CreateInvoice::class, true);
    }
}
