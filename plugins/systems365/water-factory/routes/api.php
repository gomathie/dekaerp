<?php

use Illuminate\Support\Facades\Route;
use Systems365\WaterFactory\Http\Controllers\API\V1\BatchController;
use Systems365\WaterFactory\Http\Controllers\API\V1\DayController;
use Systems365\WaterFactory\Http\Controllers\API\V1\GateController;
use Systems365\WaterFactory\Http\Controllers\API\V1\GateMoneyController;
use Systems365\WaterFactory\Http\Controllers\API\V1\ShiftController;

Route::name('admin.api.v1.water-factory.')->prefix('admin/api/v1/water-factory')->middleware(['auth:sanctum'])->group(function () {
    Route::get('batches', [BatchController::class, 'index'])->name('batches.index');
    Route::get('batches/{lot}', [BatchController::class, 'show'])->whereNumber('lot')->name('batches.show');
    Route::get('shifts/form-options', [ShiftController::class, 'formOptions'])->name('shifts.form-options');

    // GF-11: the gate, security's money, the day and differences (§8a).
    Route::get('gate/form-options', [GateController::class, 'formOptions'])->name('gate.form-options');
    Route::get('gate/customers', [GateController::class, 'customers'])->name('gate.customers');
    Route::get('gate/drivers', [GateController::class, 'drivers'])->name('gate.drivers');
    Route::get('gate/quote', [GateController::class, 'quote'])->name('gate.quote');
    Route::get('gate/sales', [GateController::class, 'sales'])->name('gate.sales.index');
    Route::get('gate/loads', [GateController::class, 'loads'])->name('gate.loads.index');
    Route::get('gate/collections', [GateMoneyController::class, 'index'])->name('gate.collections.index');
    Route::get('gate/security-people', [GateMoneyController::class, 'securityPeople'])->name('gate.security-people');
    Route::get('days/today', [DayController::class, 'show'])->name('days.today');
    Route::get('days/{date}', [DayController::class, 'show'])->where('date', '\\d{4}-\\d{2}-\\d{2}')->name('days.show');
    Route::get('differences', [DayController::class, 'differences'])->name('differences.index');
    Route::get('people', [DayController::class, 'people'])->name('people');

    Route::middleware('throttle:60,1')->group(function () {
        Route::post('batches/{lot}/release', [BatchController::class, 'release'])->whereNumber('lot')->name('batches.release');
        Route::post('batches/{lot}/hold', [BatchController::class, 'hold'])->whereNumber('lot')->name('batches.hold');
        Route::post('shifts', [ShiftController::class, 'store'])->name('shifts.store');
        Route::post('gate/sales', [GateController::class, 'storeSale'])->name('gate.sales.store');
        Route::post('gate/sales/{sale}/loads', [GateController::class, 'loadSale'])->whereNumber('sale')->name('gate.sales.loads.store');
        Route::post('gate/loads', [GateController::class, 'storeLoad'])->name('gate.loads.store');
        Route::post('gate/loads/{load}/invoice', [GateController::class, 'invoiceLoad'])->whereNumber('load')->name('gate.loads.invoice');
        Route::post('gate/collections', [GateMoneyController::class, 'store'])->name('gate.collections.store');
        Route::post('handovers', [GateMoneyController::class, 'handover'])->name('handovers.store');
        Route::post('days/{date}/close', [DayController::class, 'close'])->where('date', '\\d{4}-\\d{2}-\\d{2}')->name('days.close');
        Route::post('differences/{difference}/decide', [DayController::class, 'decide'])->whereNumber('difference')->name('differences.decide');
    });
});
