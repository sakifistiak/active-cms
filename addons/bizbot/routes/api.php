<?php

use Illuminate\Support\Facades\Route;
use Addons\Bizbot\Http\Controllers\AbandonedCartController;

// Public API Routes
Route::prefix('api/bizbot')->group(function () {
    Route::post('/save-cart', [AbandonedCartController::class, 'saveCart']);
});
