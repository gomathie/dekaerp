<?php

namespace Systems365\Sale\Services;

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

    public function cancel(Order $record, array $data = []): Order
    {
        SalesAccess::assertForCompany((int) $record->company_id);

        $record->update([
            'state'          => OrderState::CANCEL,
            'invoice_status' => InvoiceStatus::NO,
        ]);

        if ($data !== []) {
            app(OrderMailer::class)->sendCancellation($record, $data);
        }

        $record = app(OrderCalculator::class)->recompute($record);

        app(ProcurementRequester::class)->cancelOperations($record);

        OrderCanceled::dispatch($record);

        return $record;
    }
}
