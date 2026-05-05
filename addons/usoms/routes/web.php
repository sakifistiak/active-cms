<?php

use Illuminate\Support\Facades\Route;
use Addons\Usoms\Http\Controllers\WebhookController;
use Addons\Usoms\Http\Controllers\DashboardController;
use Addons\Usoms\Http\Controllers\StockController;
use Addons\Usoms\Http\Controllers\CourierController;
use Addons\Usoms\Http\Controllers\SecurityController;
use Addons\Usoms\Http\Controllers\ReportController;

Route::group(['middleware' => ['web', 'auth', 'admin'], 'prefix' => 'admin/usoms', 'as' => 'usoms.'], function () {
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Reports
    Route::group(['prefix' => 'reports'], function() {
        Route::get('/', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/sales-data', [ReportController::class, 'getSalesData'])->name('reports.sales_data');
    });

    // Stock Intelligence Routes
    Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('/stock/low-count', [StockController::class, 'getLowStockCount'])->name('stock.low_count');
    Route::post('/stock/purchase-modal', [StockController::class, 'getPurchaseModal'])->name('stock.purchase_modal');
    Route::post('/stock/adjustment-modal', [StockController::class, 'getAdjustmentModal'])->name('stock.adjustment_modal');
    Route::post('/stock/purchase', [StockController::class, 'storePurchase'])->name('stock.purchase');
    Route::post('/stock/adjustment', [StockController::class, 'storeAdjustment'])->name('stock.adjustment');

    // Courier Hub Routes
    Route::get('/courier/config', [CourierController::class, 'config'])->name('courier.config');
    Route::post('/courier/config/update', [CourierController::class, 'updateConfig'])->name('courier.update_config');
    Route::get('/courier/mapping', [CourierController::class, 'mapping'])->name('courier.mapping');
    Route::post('/courier/mapping/update', [CourierController::class, 'updateMapping'])->name('courier.update_mapping');
    Route::get('/courier/auto-match', [CourierController::class, 'autoMatch'])->name('courier.auto_match');
    Route::get('/courier/orders', [CourierController::class, 'index'])->name('courier.index');
    Route::any('/courier/send/{id}', [CourierController::class, 'sendOrder'])->name('courier.send_order');
    Route::get('/courier/label/{id}', [CourierController::class, 'printLabel'])->name('courier.print_label');
    Route::get('/courier/invoice/{id}', [CourierController::class, 'printInvoice'])->name('courier.print_invoice');
    Route::post('/courier/bulk-label', [CourierController::class, 'bulkPrintLabel'])->name('courier.bulk_label');
    Route::post('/courier/bulk-invoice', [CourierController::class, 'bulkPrintInvoice'])->name('courier.bulk_invoice');
    Route::post('/courier/bulk-send', [CourierController::class, 'bulkSendOrder'])->name('courier.bulk_send');

    // Order Shield Routes
    Route::get('/security/dashboard', [SecurityController::class, 'dashboard'])->name('security.dashboard');
    Route::get('/security/blacklist', [SecurityController::class, 'blacklist'])->name('security.blacklist');
    Route::post('/security/blacklist/add', [SecurityController::class, 'addToBlacklist'])->name('security.blacklist.add');
    Route::get('/security/blacklist/remove/{phone}', [SecurityController::class, 'removeFromBlacklist'])->name('security.blacklist.remove');
});

// Public Routes (Accessible by Guests)
Route::group(['middleware' => ['web'], 'prefix' => 'usoms', 'as' => 'usoms.'], function () {
    Route::post('/blacklist/check', [SecurityController::class, 'check_blacklist'])->name('blacklist.check');
});
