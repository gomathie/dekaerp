<?php

namespace Systems365\Account\Support;

use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\MoveWorkflow;

/**
 * Where a customer invoice stands and what to do next (invoice parity plan IZ-2/IZ-3,
 * user 2026-12-11: "see what we could emulate" from Zoho Books, which puts
 * "Overdue by 16 days" and "Payment is overdue. Send a reminder or record
 * payment" at the top of the invoice).
 *
 * It only words what the header buttons already allow; it decides nothing.
 * "Overdue" is MoveWorkflow::canSendReminder(), the one rule behind Send
 * reminder, so the line and the button cannot disagree.
 */
final class InvoiceNextStep
{
    /**
     * @return array{status: string, color: string, message: ?string}|null
     */
    public static function for(?Move $move): ?array
    {
        if (! $move instanceof Move || $move->move_type !== MoveType::OUT_INVOICE) {
            return null;
        }

        $lang = 'accounts::filament/resources/invoice/next-step';

        if ($move->state === MoveState::DRAFT) {
            return ['status' => __("{$lang}.status.draft"), 'color' => 'gray', 'message' => __("{$lang}.message.draft")];
        }

        if ($move->state !== MoveState::POSTED) {
            return null;
        }

        if (in_array($move->payment_state, [PaymentState::PAID, PaymentState::IN_PAYMENT, PaymentState::REVERSED], true)) {
            return ['status' => $move->payment_state->getLabel(), 'color' => 'success', 'message' => null];
        }

        $partly = $move->payment_state === PaymentState::PARTIAL;
        $due = $move->invoice_date_due?->copy()->startOfDay();
        $today = now()->startOfDay();

        if (app(MoveWorkflow::class)->canSendReminder($move)) {
            $days = (int) $due->diffInDays($today);

            return [
                'status'  => trans_choice("{$lang}.status.".($partly ? 'partly-overdue' : 'overdue'), $days, ['days' => $days]),
                'color'   => 'danger',
                'message' => __("{$lang}.message.overdue"),
            ];
        }

        if ($due === null) {
            return ['status' => $move->payment_state?->getLabel() ?? '', 'color' => 'info', 'message' => __("{$lang}.message.open")];
        }

        $days = (int) $today->diffInDays($due);

        return [
            'status' => $days === 0
                ? __("{$lang}.status.".($partly ? 'partly-due-today' : 'due-today'))
                : trans_choice("{$lang}.status.".($partly ? 'partly-due-in' : 'due-in'), $days, ['days' => $days]),
            'color'   => $days === 0 ? 'warning' : 'info',
            'message' => __("{$lang}.message.open"),
        ];
    }
}
