<?php

use Illuminate\Support\Facades\Route;
use Systems365\Logistics\Http\Controllers\StopLinkController;
use Systems365\Logistics\Http\Controllers\VanSaleController;
use Systems365\Logistics\Http\Controllers\TrackingController;

/*
 * The POD capture link (D15, WP-5b) - the only public route in this plugin.
 *
 * The middleware is declared here, not inherited: PackageServiceProvider loads
 * plugin web route files with a plain loadRoutesFrom(), which applies no group
 * at all. Without this the page would have no session and therefore no CSRF
 * protection on the form, and no throttling on an unauthenticated endpoint that
 * accepts file uploads.
 *
 * The token is not a route parameter to look a record up by id - it is the
 * credential, so it is matched on shape here and only ever compared as a hash.
 */
Route::middleware(['web', 'throttle:logistics-stop-link'])
    ->prefix('logistics/pod')
    ->group(function (): void {
        Route::get('{token}', [StopLinkController::class, 'show'])
            ->where('token', '[A-Za-z0-9]{32,128}')
            ->name('logistics.stop-link.show');

        Route::post('{token}', [StopLinkController::class, 'store'])
            ->where('token', '[A-Za-z0-9]{32,128}')
            ->name('logistics.stop-link.store');
    });

/*
 * The customer tracking page (WP-16). Read-only, so deliberately outside the
 * "web" group, like the invoice share page: no session, no CSRF form, and the
 * visitor's own sign-in is never read, so a staff member of another company
 * opening a customer's link cannot mix their company context into the page.
 *
 * The token is never in a path (§0b: the platform keeps request paths in its
 * logs for months). The address the customer gets is /logistics/track#<token>;
 * the page reads the fragment in the browser and posts it to the status
 * route in the request body, so the credential never appears in a request
 * line.
 */
Route::middleware(['throttle:logistics-tracking'])
    ->prefix('logistics/track')
    ->group(function (): void {
        Route::get('/', [TrackingController::class, 'landing'])
            ->name('logistics.tracking.landing');

        Route::post('/', [TrackingController::class, 'status'])
            ->name('logistics.tracking.status');
    });

Route::middleware(['web', 'throttle:logistics-stop-link'])
    ->prefix('logistics/van')
    ->group(function (): void {
        Route::get('{token}', [VanSaleController::class, 'show'])
            ->where('token', '[A-Za-z0-9]{32,128}')
            ->name('logistics.van-sale.show');

        Route::post('{token}', [VanSaleController::class, 'store'])
            ->where('token', '[A-Za-z0-9]{32,128}')
            ->name('logistics.van-sale.store');
    });
