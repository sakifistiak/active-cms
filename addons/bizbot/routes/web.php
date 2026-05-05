<?php

use Illuminate\Support\Facades\Route;
use Addons\Bizbot\Http\Controllers\BizbotController;
use Addons\Bizbot\Http\Controllers\BulkSenderController;
use Addons\Bizbot\Http\Controllers\AbandonedCartController;

Route::middleware(['web', 'auth'])->prefix('admin/bizbot')->name('bizbot.')->group(function () {
    
    // License
    Route::post('/license/activate', [BizbotController::class, 'activateLicense'])->name('license.activate');
    Route::post('/license/deactivate', [BizbotController::class, 'deactivateLicense'])->name('license.deactivate');
    
    // Settings & Dashboard
    Route::get('/', [BizbotController::class, 'index'])->name('settings');
    Route::post('/save', [BizbotController::class, 'store'])->name('settings.save');
    Route::get('/test-connection', [BizbotController::class, 'testConnection'])->name('test_connection');
    Route::get('/test-sms', [BizbotController::class, 'testSms'])->name('test_sms');
    
    // Bulk Sender
    Route::get('/bulk', [BulkSenderController::class, 'index'])->name('bulk');
    Route::post('/bulk/init', [BulkSenderController::class, 'initSession'])->name('bulk.init');
    Route::get('/bulk/process', [BulkSenderController::class, 'processBatch'])->name('bulk.process');

    // Abandoned Cart
    Route::get('/abandoned-cart', [AbandonedCartController::class, 'index'])->name('abandoned_cart');
    Route::post('/abandoned-cart/update-status', [AbandonedCartController::class, 'updateStatus'])->name('ac.update_status');
    Route::post('/abandoned-cart/send-message', [AbandonedCartController::class, 'sendMessage'])->name('ac.send_message');
    Route::post('/abandoned-cart/convert', [AbandonedCartController::class, 'convertCustomer'])->name('ac.convert');

});

// Override Core Checkout Route (Outside Admin Middleware)
Route::group(['middleware' => ['web']], function () {
    Route::post('/checkout/quick-checkout', [\Addons\Bizbot\Http\Controllers\BizbotCheckoutController::class, 'quickCheckout'])->name('checkout.quick');
});

