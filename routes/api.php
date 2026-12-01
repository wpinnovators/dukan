<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookerController;
use App\Http\Controllers\Api\V1\BrandController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\UnitController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('auth.login');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::apiResource('users', UserController::class);

        // Catalog
        Route::apiResource('brands', BrandController::class);
        Route::apiResource('bookers', BookerController::class);
        Route::apiResource('suppliers', SupplierController::class);
        Route::apiResource('categories', CategoryController::class)->except('show');
        Route::apiResource('units', UnitController::class)->except('show');
        Route::get('products/barcode/{code}', [ProductController::class, 'barcode'])->name('products.barcode');
        Route::apiResource('products', ProductController::class);

        // Inventory
        Route::post('inventory/open-box', [InventoryController::class, 'openBox'])->name('inventory.open-box');
        Route::post('products/{product}/stock-adjustments', [InventoryController::class, 'adjust'])->name('inventory.adjust');
        Route::get('inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
        Route::get('inventory/low-stock', [InventoryController::class, 'lowStock'])->name('inventory.low-stock');
    });
});
