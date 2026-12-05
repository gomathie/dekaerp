<?php

use Filament\Livewire\Notifications;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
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

/**
 * User, 2026-12-05: instead of Livewire's bare "This page has expired" dialog,
 * the page shows "DEKA just got better" with a refresh button. The page's
 * script recognises an update by the X-Deka-Updated header; any other 419 (an
 * expired session or CSRF token) has no header and keeps Livewire's dialog.
 */
it('marks the refusal of a page from an earlier release as an update', function () {
    $response = app(ExceptionHandler::class)->render(
        Request::create('/livewire/abc123/update', 'POST'),
        new LivewireReleaseTokenMismatchException,
    );

    expect($response->getStatusCode())->toBe(419)
        ->and($response->headers->get('X-Deka-Updated'))->toBe('1');
});

it('does not mark an expired session as an update', function () {
    $response = app(ExceptionHandler::class)->render(
        Request::create('/livewire/abc123/update', 'POST'),
        new TokenMismatchException,
    );

    expect($response->getStatusCode())->toBe(419)
        ->and($response->headers->has('X-Deka-Updated'))->toBeFalse();
});

it('draws the update notice in the page, translated, without a server call', function () {
    app()->setLocale('fr');

    $html = view('support::app-update')->render();

    expect($html)
        ->toContain('id="deka-app-update-template"')
        ->toContain('X-Deka-Updated')
        ->toContain(e(__('support::app-update.title')))
        ->toContain(e(__('support::app-update.action')))
        ->and(__('support::app-update.title'))->toBe('DEKA vient de s\'améliorer')
        // A Filament notification is pushed through a Livewire request, which
        // the outdated page would send with the same refused token.
        ->and($html)->not->toContain('FilamentNotification');
});
