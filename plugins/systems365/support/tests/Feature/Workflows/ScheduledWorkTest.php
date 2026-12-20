<?php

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
