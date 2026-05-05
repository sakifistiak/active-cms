<?php

namespace Addons\Usoms;

use Illuminate\Support\ServiceProvider;

class UsomsServiceProvider extends ServiceProvider
{
    public function boot()
    {
        \Log::info('UsomsServiceProvider: Booting...');
        // Load Routes
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');

        // Load Views
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'usoms');

        // Load Migrations
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        // AUTO-MIGRATION LOGIC (As requested)
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('usoms_courier_configs')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', [
                    '--path' => 'addons/usoms/database/migrations',
                    '--force' => true
                ]);
            }
        } catch (\Exception $e) {
            // Log error silently to avoid breaking the site if migration fails
            \Illuminate\Support\Facades\Log::error("USOMS Auto-Migration Failed: " . $e->getMessage());
        }

        // Register Middleware for Admin Menu Injection
        $router = $this->app['router'];
        $router->pushMiddlewareToGroup('web', \Addons\Usoms\Http\Middleware\InjectAdminMenu::class);
        $router->pushMiddlewareToGroup('web', \Addons\Usoms\Http\Middleware\CheckBlacklistMiddleware::class);
    }

    public function register()
    {
        // Bind Services - Removed hard binding for CourierInterface to allow dynamic factory usage
        // $this->app->bind(
        //     \App\Addons\Usoms\Services\Courier\CourierInterface::class,
        //     \App\Addons\Usoms\Services\Courier\Adapters\SteadfastAdapter::class
        // );
    }
}
