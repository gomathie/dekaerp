<?php

use Illuminate\Support\Facades\Route;
use Systems365\Invoice\Http\Controllers\API\V1\ExpenseController;

Route::name('admin.api.v1.invoices.')->prefix('admin/api/v1/invoices')->middleware(['auth:sanctum'])->group(function () {
    Route::get('expenses/form-options', [ExpenseController::class, 'formOptions'])->name('expenses.form-options');
    Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
});
