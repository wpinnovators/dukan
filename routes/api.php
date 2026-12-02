<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookerController;
use App\Http\Controllers\Api\V1\BrandController;
use App\Http\Controllers\Api\V1\CashClosingController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DeliveryController;
use App\Http\Controllers\Api\V1\HomeExpenseController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\KhataAccountController;
use App\Http\Controllers\Api\V1\PayableController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\PurchaseOrderController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\UnitController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\KhataCnicController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('auth.login');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('dashboard', DashboardController::class)->name('dashboard');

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

        // Purchasing
        Route::apiResource('purchase-orders', PurchaseOrderController::class)->except('destroy');
        Route::post('purchase-orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
        Route::apiResource('deliveries', DeliveryController::class)->only(['index', 'store', 'show']);
        Route::get('payables', [PayableController::class, 'index'])->name('payables.index');
        Route::get('brands/{brand}/ledger', [PayableController::class, 'ledger'])->name('payables.ledger');
        Route::post('brands/{brand}/ledger', [PayableController::class, 'store'])->name('payables.store');

        // Khata
        Route::get('khata-accounts/due', [KhataAccountController::class, 'due'])->name('khata.due');
        Route::apiResource('khata-accounts', KhataAccountController::class);
        Route::get('khata-accounts/{khata_account}/entries', [KhataAccountController::class, 'entries'])->name('khata.entries.index');
        Route::post('khata-accounts/{khata_account}/entries', [KhataAccountController::class, 'storeEntry'])->name('khata.entries.store');
        Route::get('khata-accounts/{khata_account}/cnic/{side}', KhataCnicController::class)->whereIn('side', ['front', 'back'])->name('khata.cnic');
        Route::delete('khata-entries/{khata_entry}', [KhataAccountController::class, 'destroyEntry'])->name('khata.entries.destroy');

        // Daily cash
        Route::get('cash-closings/preview', [CashClosingController::class, 'preview'])->name('cash.preview');
        Route::get('cash-closings', [CashClosingController::class, 'index'])->name('cash.index');
        Route::post('cash-closings', [CashClosingController::class, 'store'])->name('cash.store');
        Route::get('cash-closings/{cash_closing}', [CashClosingController::class, 'show'])->name('cash.show');
        Route::post('cash-closings/{cash_closing}/finalize', [CashClosingController::class, 'finalize'])->name('cash.finalize');

        // Home expenses
        Route::get('home-expenses', [HomeExpenseController::class, 'index'])->name('home.index');
        Route::post('home-expenses/items', [HomeExpenseController::class, 'storeItems'])->name('home.items');
        Route::post('home-expenses/cash', [HomeExpenseController::class, 'storeCash'])->name('home.cash');
        Route::get('home-expenses/{home_expense}', [HomeExpenseController::class, 'show'])->name('home.show');
        Route::delete('home-expenses/{home_expense}', [HomeExpenseController::class, 'destroy'])->name('home.destroy');
        Route::get('reports/home-expenses', [HomeExpenseController::class, 'report'])->name('reports.home');

        // Settings
        Route::get('settings', [SettingsController::class, 'show'])->name('settings.show');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

        // Reports
        Route::get('reports/sales', [CashClosingController::class, 'report'])->name('reports.sales');
        Route::get('reports/reorder', [ReportController::class, 'reorder'])->name('reports.reorder');
    });
});
