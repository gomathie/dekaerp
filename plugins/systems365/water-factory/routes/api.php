<?php

use Illuminate\Support\Facades\Route;
use Systems365\WaterFactory\Http\Controllers\API\V1\BatchController;
use Systems365\WaterFactory\Http\Controllers\API\V1\DayController;
use Systems365\WaterFactory\Http\Controllers\API\V1\FactoryShiftController;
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

    // Shifts in gate mode (plan 13 section 6.1 to 6.3), the names the app's
    // stand-in agreed.
    Route::get('materials', [FactoryShiftController::class, 'materials'])->name('materials');
    Route::get('baggers', [FactoryShiftController::class, 'baggers'])->name('baggers');
    Route::get('shifts/{shift}', [FactoryShiftController::class, 'show'])->whereNumber('shift')->name('shifts.show');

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
        Route::post('differences/{difference}/undo', [DayController::class, 'undo'])->whereNumber('difference')->name('differences.undo');
        Route::post('differences/{difference}/change', [DayController::class, 'change'])->whereNumber('difference')->name('differences.change');
        Route::post('days/{date}/shifts', [FactoryShiftController::class, 'store'])->where('date', '\d{4}-\d{2}-\d{2}|today')->name('days.shifts.store');
        Route::post('shifts/{shift}/issues', [FactoryShiftController::class, 'issue'])->whereNumber('shift')->name('shifts.issues.store');
        Route::put('shifts/{shift}/bagger-lines/{bagger}', [FactoryShiftController::class, 'baggerLine'])->whereNumber('shift')->whereNumber('bagger')->name('shifts.bagger-lines.update');
        Route::put('shifts/{shift}/waste', [FactoryShiftController::class, 'waste'])->whereNumber('shift')->name('shifts.waste.update');
        Route::post('shifts/{shift}/submit', [FactoryShiftController::class, 'submit'])->whereNumber('shift')->name('shifts.submit');
        Route::post('shifts/{shift}/returns', [FactoryShiftController::class, 'returns'])->whereNumber('shift')->name('shifts.returns.store');
    });
});
