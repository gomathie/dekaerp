<?php

use Illuminate\Support\Facades\Route;
use Systems365\Manufacturing\Http\Controllers\API\V1\OrderController;

Route::name('admin.api.v1.manufacturing.')->prefix('admin/api/v1/manufacturing')->middleware(['auth:sanctum'])->group(function () {
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
});
