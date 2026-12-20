<?php

namespace Systems365\Account\Http\Controllers\API\V1\Concerns;

use Exception;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Http\Requests\MovePaymentRequest;
use Systems365\Account\Http\Resources\V1\MoveResource;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\PaymentRegister;
use Systems365\Accounting\Models\Journal;
use Systems365\Support\Services\IdempotentWrites;

/**
 * The one way the API records a payment on an invoice, bill, credit note or
 * refund (2026-12-20). Each controller had its own copy and none read the
 * `Idempotency-Key`: a phone that lost the answer to a part payment sent it
 * again, the document was still open, and the money was booked twice.
 *
 * The state is judged inside the claim, not before it. Judged before, the
 * repeat of a full payment would be refused as already paid instead of
 * getting its first answer back.
 */
trait PaysDocuments
{
    /**
     * @param  string  $noun  the document in the messages, for example "credit note"
     */
    protected function payDocument(MovePaymentRequest $request, Move $move, string $noun): JsonResponse
    {
        $data = $request->validated();

        return app(IdempotentWrites::class)->run(
            $request,
            (int) $move->company_id,
            'document-payment',
            $data + ['document_id' => $move->getKey()],
            function () use ($move, $data, $noun): int {
                // Two requests for one document take turns, so the second
                // sees what the first left open.
                Move::withoutGlobalScopes()->whereKey($move->getKey())->lockForUpdate()->value('id');

                $this->registerPayment($move->refresh(), $data, $noun);

                return (int) $move->getKey();
            },
            fn (int $id, bool $replayed): ?JsonResponse => ($current = $move->fresh())
                ? (new MoveResource($current))
                    ->additional(['message' => ucfirst($noun).' payment registered successfully.'])
                    ->response()
                : null,
        );
    }

    protected function isPayable(Move $move): bool
    {
        return $move->state === MoveState::POSTED
            && in_array($move->payment_state, [PaymentState::NOT_PAID, PaymentState::PARTIAL, PaymentState::IN_PAYMENT], true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function registerPayment(Move $move, array $data, string $noun): void
    {
        if (! $this->isPayable($move)) {
            $this->refusePayment("Only posted {$noun}s with pending payment can be paid.");
        }

        $lineIds = $move->paymentTermLines
            ->filter(fn ($line) => ! $line->reconciled)
            ->pluck('id')
            ->toArray();

        if ($lineIds === []) {
            $this->refusePayment("No outstanding {$noun} payment lines found.");
        }

        try {
            $paymentData = $this->preparePaymentData($move, $data);
        } catch (Exception $exception) {
            $this->refusePayment($exception->getMessage());
        }

        if (empty($paymentData['journal_id']) || empty($paymentData['payment_method_line_id'])) {
            $this->refusePayment('Unable to determine payment journal or payment method line.');
        }

        try {
            $paymentRegister = PaymentRegister::create($paymentData);

            $paymentRegister->lines()->sync($lineIds);

            $paymentRegister->refresh();

            $paymentRegister->computeFromLines();

            $paymentRegister->save();

            AccountFacade::createPayments($paymentRegister);
        } catch (Exception $exception) {
            $this->refusePayment($exception->getMessage());
        }
    }

    /**
     * Thrown, not returned: the throw rolls back the payment and the key, so
     * a refused request can be sent again.
     */
    private function refusePayment(string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], 422));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function preparePaymentData(Move $move, array $data): array
    {
        $paymentRegister = new PaymentRegister;
        $paymentRegister->lines = $move->lines;
        $paymentRegister->company = $move->company;
        $paymentRegister->currency = $move->currency;
        $paymentRegister->currency_id = $data['currency_id'] ?? $move->currency_id;
        $paymentRegister->payment_date = $data['payment_date'] ?? now()->toDateString();
        $paymentRegister->payment_type = $move->isInbound(true) ? PaymentType::RECEIVE : PaymentType::SEND;

        $paymentRegister->computeBatches();
        $paymentRegister->computeAvailableJournalIds();

        $journalId = $data['journal_id'] ?? ($paymentRegister->available_journal_ids[0] ?? null);
        $journal = $journalId ? Journal::find($journalId) : null;

        if ($journal && empty($data['currency_id']) && $journal->currency_id) {
            $paymentRegister->currency_id = $journal->currency_id;
        }

        $paymentRegister->journal_id = $journalId;
        $paymentRegister->journal = $journal;
        $paymentRegister->computePaymentMethodLineId();

        $amountsToPay = $paymentRegister->getTotalAmountsToPay($paymentRegister->batches);
        $paymentRegister->amount = $data['amount'] ?? $amountsToPay['amount_by_default'];
        $paymentRegister->computeInstallmentsMode();

        return [
            'currency_id'             => $paymentRegister->currency_id,
            'journal_id'              => $journalId,
            'partner_bank_id'         => $data['partner_bank_id'] ?? null,
            'payment_method_line_id'  => $data['payment_method_line_id'] ?? $paymentRegister->payment_method_line_id,
            'communication'           => $data['communication'] ?? $move->name,
            'installments_mode'       => $data['installments_mode'] ?? $paymentRegister->installments_mode,
            'payment_date'            => $paymentRegister->payment_date,
            'amount'                  => $paymentRegister->amount,
        ];
    }
}
