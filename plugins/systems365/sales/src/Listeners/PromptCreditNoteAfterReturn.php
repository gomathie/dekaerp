<?php

namespace Systems365\Sale\Listeners;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Inventory\Enums\OperationType as OperationTypeKind;
use Systems365\Inventory\Events\OperationDone;
use Systems365\Inventory\Models\Move as StockMove;
use Systems365\Inventory\Models\Operation;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource as CustomerInvoiceResource;
use Systems365\PluginManager\Package;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;

/**
 * UF-049b (upstream #1926, owner decision 2026-12-31): when a customer return
 * of goods that were already invoiced is validated, offer to make a credit
 * note. A prompt only, never automatic: the button opens the invoice, whose
 * own credit dialog (`CreditNoteFromInvoice::issue()`) decides everything.
 *
 * Inventory never names Accounts: Sales hears Inventory's `OperationDone`
 * and knows both sides. The prompt shows only to the signed-in web user who
 * validated, and only for an invoice that person may change
 * (`CustomerInvoiceResource::canEdit()`, the rule behind the credit dialog's
 * DocumentEditAccess) in a company they may write to.
 */
class PromptCreditNoteAfterReturn
{
    public function handle(OperationDone $event): void
    {
        $operation = $event->operation;

        if (! $operation->return_id || ! $operation->sale_order_id) {
            return;
        }

        if (! Package::isPluginInstalled('sales') || ! Package::isPluginInstalled('invoices')) {
            return;
        }

        // A return of a delivery: goods coming back from the customer. The
        // return's own type is not asked, because a warehouse with no return
        // type gives the return the delivery's type.
        $returned = Operation::withoutGlobalScopes()->with('operationType')->find($operation->return_id);

        if ($returned?->operationType?->type !== OperationTypeKind::OUTGOING) {
            return;
        }

        $user = Auth::guard('web')->user();

        if (! $user instanceof User) {
            return;
        }

        $invoices = $this->invoicedReturnedGoods($operation->sale_order_id, (int) $operation->company_id, $this->returnedProductIds($operation->id))
            ->filter(fn (Move $invoice): bool => app(CompanyContext::class)->mayWriteTo($invoice->company_id)
                && $this->mayCredit($invoice));

        foreach ($invoices as $invoice) {
            Notification::make()
                ->info()
                ->persistent()
                ->title(__('sales::app.return-credit-note.title'))
                ->body(__('sales::app.return-credit-note.body', ['invoice' => $invoice->name]))
                ->actions([
                    Action::make('creditNote')
                        ->label(__('sales::app.return-credit-note.action'))
                        ->button()
                        ->url(CustomerInvoiceResource::getUrl('view', ['record' => $invoice])),
                ])
                ->send();
        }
    }

    /**
     * The rule behind the invoice page's credit dialog (DocumentEditAccess:
     * the page resource's `canEdit()`), asked with the resource's own model.
     * Filament answers true when no policy covers the class it is given, so a
     * record with no policy is refused here instead (fail closed).
     */
    protected function mayCredit(Move $invoice): bool
    {
        $model = CustomerInvoiceResource::getModel();
        $record = $model::withoutGlobalScopes()->find($invoice->getKey());

        return $record !== null
            && Gate::getPolicyFor($record) !== null
            && CustomerInvoiceResource::canEdit($record);
    }

    /**
     * @return list<int>
     */
    protected function returnedProductIds(int $operationId): array
    {
        return StockMove::withoutGlobalScopes()
            ->where('operation_id', $operationId)
            ->where('quantity', '>', 0)
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Posted customer invoices of the order, in the return's company, with a
     * line for a returned product. Read past the scopes by the order's own
     * keys: the person validating may see only their own records.
     *
     * @param  list<int>  $productIds
     * @return Collection<int, Move>
     */
    protected function invoicedReturnedGoods(int $orderId, int $companyId, array $productIds): Collection
    {
        if ($productIds === []) {
            return collect();
        }

        $moveIds = DB::table('sales_order_invoices')->where('order_id', $orderId)->pluck('move_id');

        return Move::withoutGlobalScopes()
            ->whereIn('id', $moveIds)
            ->where('company_id', $companyId)
            ->where('move_type', MoveType::OUT_INVOICE)
            ->where('state', MoveState::POSTED)
            ->whereHas('invoiceLines', fn ($lines) => $lines->withoutGlobalScopes()->whereIn('product_id', $productIds))
            ->orderBy('id')
            ->get();
    }
}
