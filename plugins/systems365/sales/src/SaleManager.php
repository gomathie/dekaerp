<?php

namespace Systems365\Sale;

use Systems365\Account\Models\Move as AccountMove;
use Systems365\Sale\Models\Order;
use Systems365\Sale\Models\OrderLine;
use Systems365\Sale\Services\Invoicer;
use Systems365\Sale\Services\OrderCalculator;
use Systems365\Sale\Services\OrderMailer;
use Systems365\Sale\Services\OrderWorkflow;
use Systems365\Sale\Services\ProcurementRequester;

class SaleManager
{
    public function __construct(
        protected OrderWorkflow $workflow,
        protected OrderCalculator $calculator,
        protected Invoicer $invoicer,
        protected ProcurementRequester $procurement,
        protected OrderMailer $mailer,
    ) {}

    public function sendQuotationOrOrderByEmail(Order $record, array $data = []): array
    {
        return $this->workflow->sendByEmail($record, $data);
    }

    public function lockAndUnlock(Order $record): Order
    {
        return $this->workflow->toggleLock($record);
    }

    public function confirmSaleOrder(Order $record): Order
    {
        return $this->workflow->confirm($record);
    }

    public function backToQuotation(Order $record): Order
    {
        return $this->workflow->backToQuotation($record);
    }

    public function cancelSaleOrder(Order $record, array $data = []): Order
    {
        return $this->workflow->cancel($record, $data);
    }

    public function createInvoice(Order $record, array $data = []): Order
    {
        $this->invoicer->invoiceOrder($record, $data);

        return $this->calculator->recompute($record);
    }

    public function computeSaleOrder(Order $record): Order
    {
        return $this->calculator->recompute($record);
    }

    public function computeSaleOrderLine(OrderLine $line): OrderLine
    {
        return $this->calculator->recomputeLine($line);
    }

    public function applyInventoryRules($lines, $previousProductUOMQty = false): void
    {
        $this->procurement->requestForLines($lines, $previousProductUOMQty);
    }

    public function outgoingAndIncomingMoves(OrderLine $orderLine, bool $strict = true): array
    {
        return $this->procurement->outgoingAndIncomingMoves($orderLine, $strict);
    }

    public function procuredQuantity(OrderLine $line, $previousProductUOMQty = false)
    {
        return $this->procurement->procuredQuantity($line, $previousProductUOMQty);
    }

    public function createAccountMove(Order $record): AccountMove
    {
        return $this->invoicer->createInvoice($record);
    }

    public function sendByEmail(Order $record, array $data): array
    {
        return $this->mailer->sendQuotation($record, $data);
    }

    public function cancelAndSendEmail(Order $record, array $data): void
    {
        $this->mailer->sendCancellation($record, $data);
    }
}
