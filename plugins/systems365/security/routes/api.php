<?php

use Illuminate\Support\Facades\Route;
use Systems365\Security\Http\Controllers\API\V1\AuthController;
use Systems365\Security\Http\Controllers\API\V1\MeController;

// Authentication routes (public)
Route::prefix('admin/api/v1')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
});

// Protected routes (require authentication)
Route::prefix('admin/api/v1')->middleware(['auth:sanctum'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);

    // The mobile app's session (plan MA-A3): who is signed in, their
    // companies and what each company lets them do.
    Route::get('me', [MeController::class, 'show'])->name('admin.api.v1.me');
});
