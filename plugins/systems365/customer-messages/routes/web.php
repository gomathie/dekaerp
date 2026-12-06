<?php

use Illuminate\Support\Facades\Route;
use Systems365\CustomerMessage\Http\Controllers\UnsubscribeController;

/*
 * The unsubscribe link in a customer email - the only public route here.
 *
 * Middleware is declared, not inherited: plugin route files are loaded with
 * a plain loadRoutesFrom(). "web" gives the form a session and CSRF;
 * "signed:relative" makes the link unguessable (the recipient id alone
 * would let anyone opt out every customer) and still valid behind the
 * HTTPS proxy; the throttle bounds an endpoint anyone can call.
 *
 * Opening the link only shows a button: mail scanners open links, and a
 * scanner must not unsubscribe the customer.
 */
Route::middleware(['web', 'signed:relative', 'throttle:20,1'])
    ->prefix('messages/unsubscribe')
    ->group(function (): void {
        Route::get('{recipient}', [UnsubscribeController::class, 'show'])
            ->whereNumber('recipient')
            ->name('customer-messages.unsubscribe');

        Route::post('{recipient}', [UnsubscribeController::class, 'store'])
            ->whereNumber('recipient')
            ->name('customer-messages.unsubscribe.store');
    });
