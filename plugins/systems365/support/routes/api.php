<?php

use Illuminate\Support\Facades\Route;
use Systems365\Support\Http\Controllers\API\V1\BankController;
use Systems365\Support\Http\Controllers\API\V1\CountryController;
use Systems365\Support\Http\Controllers\API\V1\CurrencyController;
use Systems365\Support\Http\Controllers\API\V1\CurrencyRateController;
use Systems365\Support\Http\Controllers\API\V1\StateController;
use Systems365\Support\Http\Controllers\API\V1\UOMCategoryController;
use Systems365\Support\Http\Controllers\API\V1\UOMController;

Route::name('admin.api.v1.support.')->prefix('admin/api/v1/support')->middleware(['auth:sanctum'])->group(function () {
    Route::apiResource('currencies', CurrencyController::class);

    Route::apiResource('currencies.rates', CurrencyRateController::class);

    Route::softDeletableApiResource('banks', BankController::class);

    Route::apiResource('countries', CountryController::class)->only(['index', 'show']);

    Route::apiResource('states', StateController::class);

    Route::apiResource('uom-categories', UOMCategoryController::class);

    Route::softDeletableApiResource('uom-categories.uoms', UOMController::class);
});
