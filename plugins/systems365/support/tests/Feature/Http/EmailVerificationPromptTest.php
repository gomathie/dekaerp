<?php

use Illuminate\Support\Facades\Route;

/**
 * UF-048g (upstream #2006): the admin panel registered an email verification
 * prompt although the user model cannot be verified, so the page always
 * answered 500. The panel no longer registers it.
 */
it('registers no email verification prompt the user model cannot serve', function (): void {
    expect(Route::has('filament.admin.auth.email-verification.prompt'))->toBeFalse();
});
