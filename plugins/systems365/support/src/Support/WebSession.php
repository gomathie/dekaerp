<?php

namespace Systems365\Support\Support;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Systems365\Security\Models\User;

/**
 * Run a web rule for someone signed in with an API token (2026-12-19).
 *
 * Several services and every Filament `canAccess()` read the person from the
 * `web` guard, which is empty under Sanctum, and building a page address
 * needs a current panel. The API calls those same rules instead of copying
 * them, so the person is placed on the web guard for the closure only and
 * taken off again: nothing is written to a session and nobody is logged in.
 *
 * Pass the authenticated person only, never an id from the request.
 */
final class WebSession
{
    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function during(User $user, Closure $callback): mixed
    {
        $guard = Auth::guard('web');
        $previous = $guard->hasUser() ? $guard->user() : null;
        $panel = Filament::getCurrentPanel();

        $guard->setUser($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        try {
            return $callback();
        } finally {
            Filament::setCurrentPanel($panel);
            $previous ? $guard->setUser($previous) : $guard->forgetUser();
        }
    }
}
