<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Models\Journal;
use Systems365\Account\Services\QuickPayment;

/**
 * "Paid now" (user, 2026-11-20): saving a new invoice confirms it and records
 * the full payment in one step (QuickPayment). Not stored on the document;
 * read by CreateInvoice/CreateBill::afterCreate(). Create only, never on
 * credit notes or refunds (they reuse these forms), and only for whoever may
 * record payments (2026-11-26), the same rule as Record payment. On a bill
 * the payment stays a draft (backlog F, 2026-11-29: vendor payments are
 * reviewed before posting).
 */
class QuickPaymentSchema
{
    public static function fields(bool $vendor = false): array
    {
        // Both forms share permission visibility; refunds and credit notes keep their separate flows.
        $visible = fn (string $operation, $livewire): bool => $operation === 'create'
            && is_object($livewire) && method_exists($livewire, 'getResource')
            && ! str_contains($livewire::getResource(), $vendor ? 'Refund' : 'CreditNote')
            && QuickPayment::mayRecordPayment();

        return [
            Toggle::make('paid_now')
                ->label(__('accounts::filament/resources/invoice/actions/pay-action.paid-now.label'))
                ->helperText(__($vendor ? 'accounts::filament/resources/bill/actions/paid-now.helper' : 'accounts::filament/resources/invoice/actions/pay-action.paid-now.helper'))
                ->live()->dehydrated(false)->visible($visible),
            Select::make('paid_journal_id')
                ->label(__('accounts::filament/resources/invoice/actions/pay-action.form.fields.paid-how'))
                ->options(fn (Get $get): array => Journal::query()
                    ->where('company_id', $get('company_id') ?: current_company_id())
                    ->whereIn('type', [JournalType::BANK, JournalType::CASH])
                    ->orderBy('sort')->pluck('name', 'id')->all())
                ->default(function (Get $get) use ($vendor): ?int {
                    $companyId = (int) ($get('company_id') ?: current_company_id());
                    $allowed = Journal::query()->where('company_id', $companyId)
                        ->whereIn('type', [JournalType::BANK, JournalType::CASH])->pluck('id')->all();

                    return QuickPayment::rememberedJournalId($companyId, $allowed, $vendor ? PaymentType::SEND : PaymentType::RECEIVE)
                        ?? Journal::query()->where('company_id', $companyId)->where('type', JournalType::CASH)->value('id');
                })
                ->required(fn (Get $get): bool => (bool) $get('paid_now'))
                ->visible(fn (Get $get, string $operation, $livewire): bool => (bool) $get('paid_now') && $visible($operation, $livewire))
                ->dehydrated(false),
        ];
    }
}
