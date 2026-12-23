<?php

use Illuminate\Support\Facades\Route;
use Systems365\Fleet\Http\Controllers\API\V1\BookingController;

// Vehicle bookings on the phone (TRACE365, 2026-12-22). The plugin's route
// hook adds the company selector and Fleet's entitlement check.
Route::name('admin.api.v1.fleet.')->prefix('admin/api/v1/fleet')->middleware(['auth:sanctum'])->group(function () {
    Route::get('booking-options', [BookingController::class, 'options'])->name('booking-options');
    Route::get('drivers/free', [BookingController::class, 'freeDrivers'])->name('drivers.free');
    Route::get('vehicles/free', [BookingController::class, 'freeVehicles'])->name('vehicles.free');
    Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('bookings/{booking}', [BookingController::class, 'show'])->whereNumber('booking')->name('bookings.show');

    // Writes are throttled; request() also keeps its own 20-an-hour limit.
    Route::middleware('throttle:60,1')->group(function () {
        Route::post('bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->whereNumber('booking')->name('bookings.cancel');
        Route::post('bookings/{booking}/approve', [BookingController::class, 'approve'])->whereNumber('booking')->name('bookings.approve');
        Route::post('bookings/{booking}/driver', [BookingController::class, 'driver'])->whereNumber('booking')->name('bookings.driver');
        Route::post('bookings/{booking}/refuse', [BookingController::class, 'refuse'])->whereNumber('booking')->name('bookings.refuse');
        Route::post('bookings/{booking}/reschedule', [BookingController::class, 'reschedule'])->whereNumber('booking')->name('bookings.reschedule');
        Route::post('bookings/{booking}/check-out', [BookingController::class, 'checkOut'])->whereNumber('booking')->name('bookings.check-out');
        Route::post('bookings/{booking}/check-in', [BookingController::class, 'checkIn'])->whereNumber('booking')->name('bookings.check-in');
    });
});
