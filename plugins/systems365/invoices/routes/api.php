<?php

use Illuminate\Support\Facades\Route;
use Systems365\Invoice\Http\Controllers\API\V1\ExpenseController;
use Systems365\Invoice\Http\Controllers\API\V1\OwnerHomeController;

Route::name('admin.api.v1.invoices.')->prefix('admin/api/v1/invoices')->middleware(['auth:sanctum'])->group(function () {
    Route::get('expenses/form-options', [ExpenseController::class, 'formOptions'])->name('expenses.form-options');
    Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
});

// The Overview on a phone (2026-12-19). It shows every module's section, so a
// company without Invoices still has one: each section's own rule decides
// (OverviewRegistry::visible()), not the Invoices grant.
Route::name('admin.api.v1.')->prefix('admin/api/v1')->middleware(['auth:sanctum'])->withoutMiddleware(['plugin.entitlement:invoices'])->group(function () {
    Route::get('attention', [OwnerHomeController::class, 'attention'])->name('attention');
    Route::get('dashboard/today', [OwnerHomeController::class, 'today'])->name('dashboard.today');
    Route::get('dashboard/overview', [OwnerHomeController::class, 'overview'])->name('dashboard.overview');
});
