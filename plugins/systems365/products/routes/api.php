<?php

use Illuminate\Support\Facades\Route;
use Systems365\Product\Http\Controllers\API\V1\AttributeController;
use Systems365\Product\Http\Controllers\API\V1\AttributeOptionController;
use Systems365\Product\Http\Controllers\API\V1\CategoryController;
use Systems365\Product\Http\Controllers\API\V1\PackagingController;
use Systems365\Product\Http\Controllers\API\V1\PriceListController;
use Systems365\Product\Http\Controllers\API\V1\ProductAttributeController;
use Systems365\Product\Http\Controllers\API\V1\ProductController;
use Systems365\Product\Http\Controllers\API\V1\ProductVariantController;
use Systems365\Product\Http\Controllers\API\V1\TagController;

// Protected routes (require authentication)
Route::name('admin.api.v1.products.')->prefix('admin/api/v1/products')->middleware(['auth:sanctum'])->group(function () {
    Route::apiResource('categories', CategoryController::class);

    Route::softDeletableApiResource('tags', TagController::class);

    Route::softDeletableApiResource('attributes', AttributeController::class);

    Route::apiResource('attributes.options', AttributeOptionController::class);

    Route::softDeletableApiResource('products', ProductController::class);

    Route::apiResource('products.attributes', ProductAttributeController::class);

    Route::softDeletableApiResource('products.variants', ProductVariantController::class);

    Route::apiResource('packagings', PackagingController::class);

    // Read only (plan 11 PL-7 / PL-Q8). Create and update stay on the screens.
    Route::apiResource('price-lists', PriceListController::class)->only(['index', 'show']);
});
