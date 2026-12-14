<?php

namespace Systems365\Account\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\InvoiceFollowUp;
use Systems365\Account\Models\Move;

/**
 * IZ-5 (invoice parity plan, Zoho's Reminders menu): stop automatic reminders for one
 * invoice, and record when the customer said they would pay.
 *
 * The only writer of `accounts_invoice_follow_ups`. Who may change them is
 * who may send that invoice a reminder (`InvoiceReminders::maySend()`, the
 * one rule), checked here again because Gate::before skips policies and a
 * Livewire call can be forged. Every change is written to the invoice's
 * history.
 */
class InvoiceFollowUps
{
    public const LANG = 'accounts::filament/resources/invoice/actions/follow-up';

    public const NOTE_MAX = 255;

    public static function mayChange(?object $user, Move $move): bool
    {
        return $move->move_type === MoveType::OUT_INVOICE
            && $move->state === MoveState::POSTED
            && InvoiceReminders::maySend($user, (int) $move->company_id);
    }

    /**
     * Whether automatic reminders skip this invoice. Read past the scopes:
     * the reminder run has no user.
     */
    public static function remindersStopped(Move $move): bool
    {
        return (bool) InvoiceFollowUp::forMove($move)?->reminders_stopped;
    }

    public function stopReminders(Move $move, bool $stop): InvoiceFollowUp
    {
        return $this->write($move, ['reminders_stopped' => $stop], __(self::LANG.($stop ? '.history.stopped' : '.history.resumed'), [
            'name' => (string) Auth::user()?->name,
        ]));
    }

    public function setExpectedPayment(Move $move, ?CarbonInterface $date, ?string $note): InvoiceFollowUp
    {
        $note = filled($note) ? trim((string) $note) : null;

        if ($note !== null && mb_strlen($note) > self::NOTE_MAX) {
            throw ValidationException::withMessages(['expected_payment_note' => __(self::LANG.'.note-too-long', ['max' => self::NOTE_MAX])]);
        }

        // A promise dated before the invoice cannot be a promise to pay it.
        if ($date !== null && $move->invoice_date !== null && $date->copy()->startOfDay()->lt($move->invoice_date->copy()->startOfDay())) {
            throw ValidationException::withMessages(['expected_payment_date' => __(self::LANG.'.date-before-invoice')]);
        }

        $history = $date === null
            ? __(self::LANG.'.history.expected-cleared', ['name' => (string) Auth::user()?->name])
            : __(self::LANG.'.history.expected-set', [
                'name' => (string) Auth::user()?->name,
                'date' => $date->translatedFormat('j M Y'),
            ]).($note !== null ? ' '.$note : '');

        return $this->write($move, [
            'expected_payment_date' => $date?->toDateString(),
            'expected_payment_note' => $date === null ? null : $note,
        ], $history);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function write(Move $move, array $values, string $history): InvoiceFollowUp
    {
        if (! static::mayChange(Auth::user(), $move)) {
            throw ValidationException::withMessages(['move' => __(self::LANG.'.refused')]);
        }

        return DB::transaction(function () use ($move, $values, $history): InvoiceFollowUp {
            $followUp = InvoiceFollowUp::withoutGlobalScopes()->lockForUpdate()->where('move_id', $move->getKey())->first()
                ?? new InvoiceFollowUp;

            $followUp->forceFill([
                ...$values,
                'move_id'       => $move->getKey(),
                'company_id'    => $move->company_id,
                'updated_by_id' => Auth::id(),
            ])->save();

            // Escaped: a note is typed text and the history renders HTML.
            $move->addMessage(['type' => 'note', 'body' => e($history)]);

            return $followUp;
        });
    }
}
