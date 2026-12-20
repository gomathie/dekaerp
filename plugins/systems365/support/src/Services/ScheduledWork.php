<?php

namespace Systems365\Support\Services;

use Closure;
use Throwable;

/**
 * Whether a frequent scheduled command has anything to do.
 *
 * Why: every scheduled command starts a second copy of the application beside
 * the scheduler, about 180 MB each. Jobs that run every minute or quarter of
 * an hour did that all day to find nothing waiting, and used more of the
 * server than people did (2026-12-20, memory limit reached in production).
 * Asked through the event's `when()`, the scheduler looks first and starts
 * the command only for real work.
 */
class ScheduledWork
{
    /**
     * A check that fails starts the command: a missed run would be silent,
     * and an exception here would stop the scheduler's other jobs.
     *
     * @param  Closure(): bool  $hasWork
     */
    public static function waiting(Closure $hasWork): bool
    {
        try {
            return $hasWork();
        } catch (Throwable $exception) {
            report($exception);

            return true;
        }
    }
}
