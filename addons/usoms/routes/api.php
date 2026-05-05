<?php

use Illuminate\Support\Facades\Route;
use App\Addons\Usoms\Http\Controllers\WebhookController;

Route::group(['prefix' => 'api/v2/usoms', 'middleware' => ['api']], function () {
    
    // Webhook for Courier Updates
    Route::post('/webhook', [WebhookController::class, 'handle']);

    // Other API endpoints
    // Route::post('/stock/update', [StockController::class, 'update']);
});
