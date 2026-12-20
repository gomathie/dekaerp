<?php

use Illuminate\Support\Facades\Route;
use Systems365\Procedure\Http\Controllers\API\V1\ProcedureController;

Route::name('admin.api.v1.procedures.')->prefix('admin/api/v1/procedures')->group(function () {
    // No token: the phone's browser opens it. The controller checks the
    // signature and judges the person again.
    Route::get('attachments/{attachment}', [ProcedureController::class, 'attachment'])
        ->whereNumber('attachment')
        ->middleware('throttle:60,1')
        ->name('attachment');

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('/', [ProcedureController::class, 'index'])->name('index');
        Route::get('{id}', [ProcedureController::class, 'show'])->whereNumber('id')->name('show');
    });
});
