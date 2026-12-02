<?php

use App\Http\Controllers\Admin\BookerController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CashClosingController;
use App\Http\Controllers\Admin\DeliveryController;
use App\Http\Controllers\Admin\HomeExpenseController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\KhataController;
use App\Http\Controllers\Admin\LookupController;
use App\Http\Controllers\Admin\PayableController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PurchaseOrderController;
use App\Http\Controllers\Admin\ReorderReportController;
use App\Http\Controllers\Admin\ShopSettingsController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\KhataCnicController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('users', UserController::class)->except('show');

    // Catalog
    Route::resource('brands', BrandController::class)->except('show');
    Route::resource('bookers', BookerController::class)->except('show');
    Route::resource('suppliers', SupplierController::class)->except('show');
    Route::resource('products', ProductController::class)->except('show');
    Route::get('lookups', [LookupController::class, 'index'])->name('lookups.index');
    Route::post('lookups/categories', [LookupController::class, 'storeCategory'])->name('lookups.categories.store');
    Route::put('lookups/categories/{category}', [LookupController::class, 'updateCategory'])->name('lookups.categories.update');
    Route::delete('lookups/categories/{category}', [LookupController::class, 'destroyCategory'])->name('lookups.categories.destroy');
    Route::post('lookups/units', [LookupController::class, 'storeUnit'])->name('lookups.units.store');
    Route::put('lookups/units/{unit}', [LookupController::class, 'updateUnit'])->name('lookups.units.update');
    Route::delete('lookups/units/{unit}', [LookupController::class, 'destroyUnit'])->name('lookups.units.destroy');

    // Inventory
    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
    Route::post('inventory/open-box', [InventoryController::class, 'openBox'])->name('inventory.open-box');
    Route::post('inventory/{product}/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');

    // Purchasing
    Route::resource('purchase-orders', PurchaseOrderController::class)->except('destroy');
    Route::post('purchase-orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
    Route::resource('deliveries', DeliveryController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('payables', [PayableController::class, 'index'])->name('payables.index');
    Route::get('payables/{brand}', [PayableController::class, 'show'])->name('payables.show');
    Route::post('payables/{brand}', [PayableController::class, 'store'])->name('payables.store');

    // Khata
    Route::resource('khata', KhataController::class)->parameters(['khata' => 'khata_account']);
    Route::post('khata/{khata_account}/entries', [KhataController::class, 'storeEntry'])->name('khata.entries.store');
    Route::get('khata/{khata_account}/cnic/{side}', KhataCnicController::class)->whereIn('side', ['front', 'back'])->name('khata.cnic');
    Route::delete('khata-entries/{khata_entry}', [KhataController::class, 'destroyEntry'])->name('khata.entries.destroy');

    // Daily cash
    Route::get('cash', [CashClosingController::class, 'index'])->name('cash.index');
    Route::get('cash/count', [CashClosingController::class, 'create'])->name('cash.create');
    Route::post('cash', [CashClosingController::class, 'store'])->name('cash.store');
    Route::post('cash/{cash_closing}/finalize', [CashClosingController::class, 'finalize'])->name('cash.finalize');

    // Home expenses
    Route::get('home', [HomeExpenseController::class, 'index'])->name('home.index');
    Route::get('home/items', [HomeExpenseController::class, 'create'])->name('home.create');
    Route::post('home/items', [HomeExpenseController::class, 'storeItems'])->name('home.items');
    Route::post('home/cash', [HomeExpenseController::class, 'storeCash'])->name('home.cash');
    Route::delete('home/{home_expense}', [HomeExpenseController::class, 'destroy'])->name('home.destroy');

    // Shop settings
    Route::get('shop-settings', [ShopSettingsController::class, 'edit'])->name('shop-settings.edit');
    Route::put('shop-settings', [ShopSettingsController::class, 'update'])->name('shop-settings.update');

    // Reports
    Route::get('reports/reorder', ReorderReportController::class)->name('reports.reorder');
});
