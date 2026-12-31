<?php

namespace Systems365\Account\Livewire;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Filament\Resources\BillResource;
use Systems365\Account\Filament\Resources\CreditNoteResource;
use Systems365\Account\Filament\Resources\InvoiceResource;
use Systems365\Account\Filament\Resources\PaymentResource;
use Systems365\Account\Filament\Resources\RefundResource;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\PartialReconcile;
use Systems365\Account\Support\DocumentEditAccess;
use Systems365\Support\Models\Currency;
use Systems365\Support\Support\CompanyCurrencyEquivalent;

class InvoiceSummary extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public $record = null;

    public $subtotal = 0;

    public $totalDiscount = 0;

    public $totalTax = 0;

    public $grandTotal = 0;

    public $amountTax = 0;

    public $rounding = 0;

    public $currency = null;

    public $reconcilablePayments = null;

    public $reconciledPayments = null;

    protected $listeners = [
        'itemUpdated'           => 'refreshSummary',
        'refreshInvoiceSummary' => 'refreshFromRecord',
    ];

    public function refreshSummary($totals)
    {
        $this->subtotal = $totals['subtotal'];
        $this->totalTax = $totals['totalTax'];
        $this->grandTotal = $totals['grandTotal'];
        $this->amountTax = $totals['totalTax'];
        $this->rounding = $totals['rounding'];

        // Follow the invoice's currency when it changes (2026-11-19).
        if (! empty($totals['currencyId']) && (int) $totals['currencyId'] !== (int) ($this->currency?->id ?? 0)) {
            $this->currency = Currency::find($totals['currencyId']);
        }
    }

    public function refreshFromRecord()
    {
        $this->record?->refresh();
    }

    public function reconcileAction(): Action
    {
        return Action::make('reconcile')
            ->label(__('accounts::filament/resources/invoice.summary.actions.reconcile.label'))
            ->icon('heroicon-o-check-circle')
            ->size('xs')
            ->requiresConfirmation()
            // UF-044b (upstream #1813): Add applied a payment for anyone who
            // could open the invoice. Same rule as Confirm (UF-044a).
            ->authorize(fn (): bool => $this->mayChangeRecord())
            ->action(function (array $arguments) {
                if (! $this->mayChangeRecord()) {
                    DocumentEditAccess::notifyRefused();

                    return;
                }

                // Only a line this invoice offers in its own "outstanding"
                // list. The id came from the browser: any other move line
                // (another customer's, another company's) or an unknown id
                // is refused with one notice, never reconciled or a 500.
                $lineId = $this->offeredLineId($arguments['lineId'] ?? null);

                if ($lineId === null) {
                    DocumentEditAccess::notifyRefused('not-on-document');

                    return;
                }

                $lines = MoveLine::query()->whereKey($lineId)->get();

                $lines = $lines->merge($this->record->lines->filter(fn ($line) => $line->account_id == $lines->first()->account_id && ! $line->reconciled
                ));

                AccountFacade::reconcile($lines);
            })
            ->after(fn () => $this->js('window.location.reload()'));
    }

    public function unReconcileAction(): Action
    {
        return Action::make('unReconcile')
            ->label(__('accounts::filament/resources/invoice.summary.actions.unreconcile.label'))
            ->icon('heroicon-o-x-circle')
            ->size('xs')
            ->requiresConfirmation()
            // UF-044b (upstream #1813): Unlink removed a payment from any
            // partial id, for anyone who could open the invoice.
            ->authorize(fn (): bool => $this->mayChangeRecord())
            ->action(function (array $arguments) {
                if (! $this->mayChangeRecord()) {
                    DocumentEditAccess::notifyRefused();

                    return;
                }

                // Only a partial this invoice lists as one of its own
                // payments; any other id is refused, never unlinked.
                $partialId = $this->reconciledPartialId($arguments['partial_id'] ?? null);

                $partialReconcile = $partialId === null ? null : PartialReconcile::query()->find($partialId);

                if ($partialReconcile === null) {
                    DocumentEditAccess::notifyRefused('not-on-document');

                    return;
                }

                AccountFacade::unReconcile($partialReconcile);
            })
            ->after(fn () => $this->js('window.location.reload()'));
    }

    /**
     * UF-044a/b: the one edit rule, asked of the record's own policy (this
     * component has no resource page of its own).
     */
    protected function mayChangeRecord(): bool
    {
        return $this->record instanceof Model
            && DocumentEditAccess::mayChange($this->record, $this);
    }

    protected function offeredLineId(mixed $lineId): ?int
    {
        if (! is_numeric($lineId)) {
            return null;
        }

        $offered = collect($this->record->getReconcilablePayments()['lines'] ?? [])
            ->pluck('id')
            ->map(fn ($id): int => (int) $id);

        return $offered->contains((int) $lineId) ? (int) $lineId : null;
    }

    protected function reconciledPartialId(mixed $partialId): ?int
    {
        if (! is_numeric($partialId)) {
            return null;
        }

        $reconciled = collect($this->record->getReconciledPayments()['lines'] ?? [])
            ->pluck('partial_id')
            ->map(fn ($id): int => (int) $id);

        return $reconciled->contains((int) $partialId) ? (int) $partialId : null;
    }

    public function getResourceUrl($record): ?string
    {
        return match ($record['move_type']) {
            MoveType::OUT_INVOICE => InvoiceResource::getUrl('view', ['record' => $record['move_id']]),
            MoveType::IN_INVOICE  => BillResource::getUrl('view', ['record' => $record['move_id']]),
            MoveType::OUT_REFUND  => CreditNoteResource::getUrl('view', ['record' => $record['move_id']]),
            MoveType::IN_REFUND   => RefundResource::getUrl('view', ['record' => $record['move_id']]),
            // UF-050f (upstream #1869): a credit from a manual journal entry
            // has no payment, and building a payment link with no id threw,
            // so the whole invoice page failed. It is listed without a link.
            MoveType::ENTRY => filled($record['account_payment_id'] ?? null)
                ? PaymentResource::getUrl('view', ['record' => $record['account_payment_id']])
                : null,
            default => null,
        };
    }

    public function render()
    {
        $this->reconcilablePayments = $this->record?->getReconcilablePayments();

        $this->reconciledPayments = $this->record?->getReconciledPayments();

        // The company-currency value under a foreign-currency total (TRACE365,
        // 2026-11-23). A saved document in the same currency keeps its own rate.
        $sameCurrency = $this->record && (int) $this->record->currency_id === (int) ($this->currency?->id ?? 0);

        return view('accounts::livewire/invoice-summary', [
            'companyEquivalent' => CompanyCurrencyEquivalent::line(
                (float) $this->grandTotal,
                $this->currency,
                $this->record?->company ?? current_company(),
                $this->record?->invoice_date,
                $sameCurrency ? (float) $this->record->invoice_currency_rate : null,
            ),
        ]);
    }
}
