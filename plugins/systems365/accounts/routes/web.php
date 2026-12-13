<?php

use Illuminate\Support\Facades\Route;
use Systems365\Account\Http\Controllers\InvoiceShareController;
use Systems365\Account\Services\InvoiceShareLinks;

/*
 * IZ-8 (invoice parity plan): the public page of a shared invoice - the only public route
 * in this plugin.
 *
 * Deliberately not in the "web" group: these pages are read-only GETs, need
 * no form and no CSRF token, and must not start a session or read the
 * visitor's own sign-in (a staff member of another company opening a
 * customer's link would otherwise mix their own company context into the
 * page). Throttled, because anyone can call it.
 *
 * The token is the credential, matched on shape here and only ever compared
 * as a hash.
 */
Route::middleware(['throttle:invoice-share-link'])
    ->prefix('share/invoice')
    ->group(function (): void {
        Route::get('{token}', [InvoiceShareController::class, 'show'])
            ->where('token', InvoiceShareLinks::TOKEN_PATTERN)
            ->name('accounts.invoice-share.show');

        Route::get('{token}/pdf', [InvoiceShareController::class, 'pdf'])
            ->where('token', InvoiceShareLinks::TOKEN_PATTERN)
            ->name('accounts.invoice-share.pdf');
    });
