<?php

namespace Addons\LicenseBypass;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Addons\LicenseBypass\Http\Controllers\BypassController;
use Illuminate\Foundation\AliasLoader;

class LicenseBypassServiceProvider extends ServiceProvider
{
    public function register()
    {
        // 1. Bypass CoreComponentRepository by aliasing it to our empty class
        $loader = AliasLoader::getInstance();
        $loader->alias('CoreComponentRepository', \Addons\LicenseBypass\BypassRepository::class);
    }

    public function boot()
    {
        // 2. Override Addon installation routes
        Route::middleware(['web', 'auth', 'admin'])
            ->prefix('admin')
            ->group(function () {
                Route::post('/addons', [BypassController::class, 'store'])->name('addons.store');
                Route::post('/addons/activation', [BypassController::class, 'activation'])->name('addons.activation');
            });

        // 3. Load hook view
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'license_bypass');

        // 4. Register Middleware for UI Hooks
        $this->registerMiddleware(\Addons\LicenseBypass\Http\Middleware\BypassHookMiddleware::class);
    }

    /**
     * Register middleware
     */
    protected function registerMiddleware($middleware)
    {
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        $kernel->pushMiddleware($middleware);
    }
}
