<?php

namespace Systems365\Logistics\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Systems365\Chatter\Models\Message;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Support\DriverAccess;
use Systems365\Security\Models\User;

/**
 * A driver tells the office about a problem on their trip from the phone
 * (driver API, 2026-12-23). It is a note in the trip's history, where the
 * dispatcher already reads what happened on a trip: no new table.
 *
 * Only the trip's own driver may write one (DriverAccess), checked here as
 * well as in the controller, and never on a finished or cancelled trip. The
 * text is the driver's own words and is escaped before it is stored, because
 * the history prints a note's body as HTML.
 */
class DriverProblems
{
    public const KINDS = ['breakdown', 'accident', 'damage', 'delay', 'road', 'other'];

    /** $at is when the driver saw it, from the phone (PhoneTime checked); it is written into the note. */
    public function report(User $user, Trip $trip, string $kind, string $description, ?CarbonInterface $at = null): Message
    {
        if (! DriverAccess::mayDriveTrip($user, $trip)) {
            throw ValidationException::withMessages(['trip' => __('logistics::driver-api.errors.not-your-trip')]);
        }

        Validator::make(['kind' => $kind, 'description' => $description], [
            'kind'        => ['required', 'in:'.implode(',', self::KINDS)],
            'description' => ['required', 'string', 'max:2000'],
        ])->validate();

        if (in_array($trip->state->value, ['completed', 'cancelled'], true)) {
            throw ValidationException::withMessages(['trip' => __('logistics::driver-api.errors.trip-closed')]);
        }

        return $trip->addMessage([
            'type' => 'note',
            'body' => e(__('logistics::driver-api.problem.note', [
                'kind'        => __('logistics::driver-api.problem.kinds.'.$kind),
                'description' => $description,
            ]).($at ? ' '.__('logistics::driver-api.problem.at', ['time' => $at->format('d M Y H:i')]) : '')),
        ]);
    }
}
