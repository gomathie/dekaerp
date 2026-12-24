<?php

namespace Systems365\Support\Support;

use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * When something happened, as the phone says (user, 2026-12-24: drivers).
 * A phone that was offline sends its record later; without its own time the
 * record would carry the sending time. Accepted from 72 hours back to 5
 * minutes ahead (a phone clock a little fast), the window the water factory
 * gate already uses; anything else is refused, never moved to "now".
 */
class PhoneTime
{
    public const HOURS_BACK = 72;

    public const MINUTES_AHEAD = 5;

    /**
     * @throws ValidationException on a time outside the window or not a time at all
     */
    public static function parse(mixed $value, string $field = 'happened_at'): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            $at = Carbon::parse((string) $value);
        } catch (\Throwable) {
            throw ValidationException::withMessages([$field => __('support::phone-time.invalid')]);
        }

        if ($at->gt(now()->addMinutes(self::MINUTES_AHEAD)) || $at->lt(now()->subHours(self::HOURS_BACK))) {
            throw ValidationException::withMessages([$field => __('support::phone-time.outside', [
                'hours' => self::HOURS_BACK,
            ])]);
        }

        return $at;
    }
}
