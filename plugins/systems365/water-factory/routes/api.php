<?php

use Illuminate\Support\Facades\Route;
use Systems365\WaterFactory\Http\Controllers\API\V1\BatchController;
use Systems365\WaterFactory\Http\Controllers\API\V1\ShiftController;

Route::name('admin.api.v1.water-factory.')->prefix('admin/api/v1/water-factory')->middleware(['auth:sanctum'])->group(function () {
    Route::get('batches', [BatchController::class, 'index'])->name('batches.index');
    Route::get('batches/{lot}', [BatchController::class, 'show'])->whereNumber('lot')->name('batches.show');
    Route::get('shifts/form-options', [ShiftController::class, 'formOptions'])->name('shifts.form-options');

    Route::middleware('throttle:60,1')->group(function () {
        Route::post('batches/{lot}/release', [BatchController::class, 'release'])->whereNumber('lot')->name('batches.release');
        Route::post('batches/{lot}/hold', [BatchController::class, 'hold'])->whereNumber('lot')->name('batches.hold');
        Route::post('shifts', [ShiftController::class, 'store'])->name('shifts.store');
    });
});
