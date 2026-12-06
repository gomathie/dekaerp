<?php

namespace Systems365\Account;

use Illuminate\Support\Collection;
use Systems365\Account\Models\Move as AccountMove;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\Payment;
use Systems365\Account\Models\PaymentRegister;
use Systems365\Account\Services\DynamicLineSynchronizer;
use Systems365\Account\Services\ExchangeDifferenceRecorder;
use Systems365\Account\Services\MoveCalculator;
use Systems365\Account\Services\MoveWorkflow;
use Systems365\Account\Services\PaymentRegistrar;
use Systems365\Account\Services\Reconciler;

class AccountManager
{
    public function __construct(
        protected MoveWorkflow $workflow,
        protected MoveCalculator $calculator,
        protected DynamicLineSynchronizer $synchronizer,
        protected Reconciler $reconciler,
        protected PaymentRegistrar $payments,
        protected ExchangeDifferenceRecorder $exchangeDifferences,
    ) {}

    public function cancelMove(AccountMove $record, ?string $reason = null): AccountMove
    {
        return $this->workflow->cancel($record, $reason);
    }

    public function confirmMove(AccountMove $record): AccountMove
    {
        return $this->workflow->post($record);
    }

    public function setAsCheckedMove(AccountMove $record): AccountMove
    {
        return $this->workflow->markChecked($record);
    }

    public function resetToDraftMove(AccountMove $record, ?string $reason = null): AccountMove
    {
        return $this->workflow->resetToDraft($record, $reason);
    }

    public function printAndSendMove(AccountMove $record, array $data): AccountMove
    {
        return $this->workflow->sendByEmail($record, $data);
    }

    public function sendInvoiceReminder(AccountMove $record): AccountMove
    {
        return $this->workflow->sendReminder($record);
    }

    public function reverseMoves($moves, array $defaultValues = [], bool $cancel = false): Collection
    {
        return $this->workflow->reverse(collect($moves), $defaultValues, $cancel);
    }

    public function isConfirmAllowedForMove(AccountMove $record): void
    {
        $this->workflow->assertPostable($record);
    }

    public function computeAccountMove(AccountMove $record): AccountMove
    {
        return $this->calculator->recompute($record);
    }

    public function recomputeMoveTotals(AccountMove $move): AccountMove
    {
        return $this->calculator->recomputeTotals($move);
    }

    public function recomputeMoveLineTotals(MoveLine $line): MoveLine
    {
        return $this->calculator->recomputeLine($line);
    }

    public function productBaseLine(MoveLine $line): array
    {
        return $this->calculator->productBaseLine($line);
    }

    public function roundedBaseAndTaxLines(AccountMove $move, bool $roundFromTaxLines = true): array
    {
        return $this->calculator->roundedBaseAndTaxLines($move, $roundFromTaxLines);
    }

    public function syncGeneratedLines(AccountMove $move): void
    {
        $this->synchronizer->sync($move);
    }

    public function reconcile($lines): void
    {
        $this->reconciler->reconcile($lines);
    }

    public function reconcileReversedMoves($moves, $reverseMoves)
    {
        return $this->reconciler->reconcileReversals($moves, $reverseMoves);
    }

    public function unReconcile($partialReconcile): void
    {
        $this->reconciler->unReconcile($partialReconcile);
    }

    public function isReconciliationAllowedForLines($lines): void
    {
        $this->reconciler->assertReconcilable(collect($lines));
    }

    public function createPayments(PaymentRegister $paymentRegister, bool $post = true): void
    {
        $this->payments->register($paymentRegister, $post);
    }

    public function postPayment(Payment $payment): Payment
    {
        return $this->payments->postPayment($payment);
    }

    public function createExchangeDifferenceMoves(array $differences): array
    {
        return $this->exchangeDifferences->postDifferences($differences);
    }
}
