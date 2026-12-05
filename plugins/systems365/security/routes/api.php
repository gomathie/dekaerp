<?php

use Illuminate\Support\Facades\Route;
use Systems365\Security\Http\Controllers\API\V1\AuthController;

// Authentication routes (public)
Route::prefix('admin/api/v1')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
});

// Protected routes (require authentication)
Route::prefix('admin/api/v1')->middleware(['auth:sanctum'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
});
