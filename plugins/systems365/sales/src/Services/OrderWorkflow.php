<?php

namespace Systems365\Sale\Services;

use Illuminate\Support\Facades\DB;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Sale\Enums\InvoiceStatus;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Events\OrderCanceled;
use Systems365\Sale\Events\OrderConfirmed;
use Systems365\Sale\Events\OrderDrafted;
use Systems365\Sale\Events\OrderLocked;
use Systems365\Sale\Events\OrderUnlocked;
use Systems365\Sale\Models\Order;
use Systems365\Sale\Settings\QuotationAndOrderSettings;
use Systems365\Sale\Support\SalesAccess;

class OrderWorkflow
{
    public function __construct(protected QuotationAndOrderSettings $settings) {}

    public function sendByEmail(Order $record, array $data = []): array
    {
        SalesAccess::assertForCompany((int) $record->company_id);

        $result = app(OrderMailer::class)->sendQuotation($record, $data);

        if (! empty($result['sent'])) {
            app(OrderCalculator::class)->recompute($record);
        }

        return $result;
    }

    public function toggleLock(Order $record): Order
    {
        SalesAccess::assertForCompany((int) $record->company_id);

        $record->update(['locked' => ! $record->locked]);

        $record = app(OrderCalculator::class)->recompute($record);

        $record->locked
            ? OrderLocked::dispatch($record)
            : OrderUnlocked::dispatch($record);

        return $record;
    }

    public function confirm(Order $record): Order
    {
        SalesAccess::assertForCompany((int) $record->company_id);

        $record->update([
            'state'          => OrderState::SALE,
            'invoice_status' => InvoiceStatus::TO_INVOICE,
        ]);

        app(ProcurementRequester::class)->requestForLines($record->lines);

        $record->update(['locked' => $this->settings->enable_lock_confirm_sales]);

        $record = app(OrderCalculator::class)->recompute($record);

        OrderConfirmed::dispatch($record);

        return $record;
    }

    public function backToQuotation(Order $record): Order
    {
        SalesAccess::assertForCompany((int) $record->company_id);

        $record->update([
            'state'          => OrderState::DRAFT,
            'invoice_status' => InvoiceStatus::NO,
        ]);

        $record = app(OrderCalculator::class)->recompute($record);

        OrderDrafted::dispatch($record);

        return $record;
    }

    /**
     * @param  bool  $cancelDraftInvoices  false only when the order is being
     *                                     cancelled because its own source
     *                                     invoice was reset or cancelled
     *                                     (`OrderFromInvoice::handleUndone()`):
     *                                     that invoice must stay a draft.
     */
    public function cancel(Order $record, array $data = [], bool $cancelDraftInvoices = true): Order
    {
        SalesAccess::assertForCompany((int) $record->company_id);

        DB::transaction(function () use ($record, $cancelDraftInvoices) {
            $record->update([
                'state'          => OrderState::CANCEL,
                'invoice_status' => InvoiceStatus::NO,
            ]);

            if ($cancelDraftInvoices) {
                $this->cancelDraftInvoices($record);
            }
        });

        if ($data !== []) {
            app(OrderMailer::class)->sendCancellation($record, $data);
        }

        $record = app(OrderCalculator::class)->recompute($record);

        app(ProcurementRequester::class)->cancelOperations($record);

        OrderCanceled::dispatch($record);

        return $record;
    }

    /**
     * UF-050a (upstream #1913): cancelling an order left its draft invoices
     * open, and confirming one later billed the customer for a cancelled
     * order. Drafts are cancelled with the order; posted invoices are left
     * alone (they need a credit note, never a silent change). Read past the
     * scopes by the order's own links, so a user who sees only their own
     * records still cancels every draft of the order, and only drafts of the
     * order's company.
     */
    protected function cancelDraftInvoices(Order $record): void
    {
        $moveIds = DB::table('sales_order_invoices')
            ->where('order_id', $record->getKey())
            ->pluck('move_id');

        Move::withoutGlobalScopes()
            ->whereIn('id', $moveIds)
            ->where('company_id', $record->company_id)
            ->where('state', MoveState::DRAFT)
            ->get()
            ->each(fn (Move $invoice) => AccountFacade::cancelMove($invoice));
    }
}
