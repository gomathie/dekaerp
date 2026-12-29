<?php

use Illuminate\Console\Scheduling\Schedule;
use Systems365\Support\Services\ScheduledWork;

/**
 * The check the scheduler makes before it starts a frequent command. A check
 * that fails must not stop the scheduler or hide the work.
 */
it('starts the command when the check finds work or cannot answer', function (): void {
    expect(ScheduledWork::waiting(fn (): bool => true))->toBeTrue()
        ->and(ScheduledWork::waiting(fn (): bool => false))->toBeFalse()
        ->and(ScheduledWork::waiting(fn (): bool => throw new RuntimeException('database gone')))->toBeTrue();
});

/**
 * Owner, 2026-12-28 ("let the app sleep"): Laravel Cloud wakes the app at
 * every scheduled time, so frequent jobs share one interval (30 minutes by
 * default) at the same minutes.
 */
it('runs frequent jobs on the shared interval and falls back on a bad value', function (): void {
    $event = fn () => app(Schedule::class)->command('list');

    expect(ScheduledWork::frequently($event())->expression)->toBe('*/30 * * * *');

    config(['app.frequent_schedule_minutes' => 15]);
    expect(ScheduledWork::frequently($event())->expression)->toBe('*/15 * * * *');

    config(['app.frequent_schedule_minutes' => 7]);
    expect(ScheduledWork::minutes())->toBe(30);

    config(['app.frequent_schedule_minutes' => 1]);
    expect(ScheduledWork::minutes())->toBe(30);
});

it('schedules no job more often than the shared interval', function (): void {
    require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';
    TestBootstrapHelper::ensureERPInstalled();

    $tooOften = collect(app(Schedule::class)->events())
        ->filter(function ($event): bool {
            $minute = explode(' ', $event->expression)[0];

            return $minute === '*' || (str_starts_with($minute, '*/') && (int) substr($minute, 2) < ScheduledWork::minutes());
        })
        ->map(fn ($event): string => (string) ($event->command ?? $event->description))
        ->values()
        ->all();

    expect($tooOften)->toBe([]);
});
