<?php

use Filament\Livewire\Notifications;
use Livewire\Exceptions\LivewireReleaseTokenMismatchException;
use Livewire\Features\SupportReleaseTokens\ReleaseToken;

/**
 * Sentry DEKAERP-25 (2026-12-05): the Livewire release token was pinned to
 * 'a', so a page opened before a deploy kept posting outdated component data
 * and failed with PublicPropertyNotFoundException. The token now follows the
 * app version, which every release changes, so Livewire answers 419 "This
 * page has expired" and the browser offers to reload.
 */
it('ties the Livewire release token to the app version', function () {
    expect(config('livewire.release_token'))->toBe((string) config('app.version'))
        ->and(ReleaseToken::generate(Notifications::class))->toContain((string) config('app.version'));
});

it('refuses a request from a page built by an earlier release', function () {
    $snapshot = ['memo' => [
        'name'    => app('livewire.factory')->resolveComponentName(Notifications::class),
        'release' => 'a-a-a',
    ]];

    expect(fn () => ReleaseToken::verify($snapshot))->toThrow(LivewireReleaseTokenMismatchException::class);
});
