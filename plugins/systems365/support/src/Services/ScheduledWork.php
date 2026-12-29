<?php

namespace Systems365\Support\Services;

use Closure;
use Illuminate\Console\Scheduling\Event;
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
     * Run a frequent job on the shared interval, at the same minutes for
     * every job (:00 and :30 by default), so one wake of the app serves them
     * all and it can sleep between (2026-12-28). Never give a job its own
     * everyMinute/everyFiveMinutes again: Laravel Cloud wakes the app for it.
     */
    public static function frequently(Event $event): Event
    {
        return $event->cron('*/'.static::minutes().' * * * *');
    }

    /**
     * Between 5 and 60 minutes; anything else falls back to 30.
     */
    public static function minutes(): int
    {
        $minutes = (int) config('app.frequent_schedule_minutes', 30);

        return $minutes >= 5 && $minutes <= 60 && 60 % $minutes === 0 ? $minutes : 30;
    }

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
