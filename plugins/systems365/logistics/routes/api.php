<?php

use Illuminate\Support\Facades\Route;
use Systems365\Logistics\Http\Controllers\API\V1\DriverController;

// The driver's own trips on the phone (2026-12-23). The plugin's route hook
// adds the company selector and Logistics' entitlement check.
Route::name('admin.api.v1.logistics.driver.')->prefix('admin/api/v1/logistics/driver')->middleware(['auth:sanctum'])->group(function () {
    Route::get('trips', [DriverController::class, 'trips'])->name('trips.index');
    Route::get('trips/{trip}', [DriverController::class, 'show'])->whereNumber('trip')->name('trips.show');

    Route::middleware('throttle:60,1')->group(function () {
        Route::post('trips/{trip}/start', [DriverController::class, 'start'])->whereNumber('trip')->name('trips.start');
        Route::post('trips/{trip}/complete', [DriverController::class, 'complete'])->whereNumber('trip')->name('trips.complete');
        Route::post('trips/{trip}/stops/{stop}/deliver', [DriverController::class, 'deliver'])->whereNumber(['trip', 'stop'])->name('stops.deliver');
        Route::post('trips/{trip}/stops/{stop}/fail', [DriverController::class, 'fail'])->whereNumber(['trip', 'stop'])->name('stops.fail');
        Route::post('trips/{trip}/fuel-entries', [DriverController::class, 'fuel'])->whereNumber('trip')->name('trips.fuel');
        Route::post('trips/{trip}/problems', [DriverController::class, 'problem'])->whereNumber('trip')->name('trips.problem');
    });
});
