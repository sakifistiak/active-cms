<?php

namespace Addons\Bizbot;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Routing\Router;

class BizbotServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // Register Services
        // $this->app->singleton(BizbotApiService::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Check Addon Activation Status
        try {
            if (!Schema::hasTable('addons') ||
                !\App\Models\Addon::where('unique_identifier', 'bizbot')->where('activated', 1)->exists()) {
                return;
            }
        } catch (\Throwable $e) {
            return;
        }

        // Load Routes
        if (file_exists(__DIR__ . '/../routes/web.php')) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        }
        if (file_exists(__DIR__ . '/../routes/api.php')) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
        }

        // Load Views
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'bizbot');

        // Load Migrations
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        // Publish Assets
        $this->publishes([
            __DIR__ . '/../resources/assets/js' => public_path('vendor/bizbot/js'),
        ], 'bizbot-assets');


        // Auto-Migration Check
        try {
            if (!Schema::hasTable('bizbot_settings')) {
                Artisan::call('migrate', [
                    '--path' => 'addons/bizbot/database/migrations',
                    '--force' => true
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Bizbot Auto-Migration Failed: " . $e->getMessage());
        }

        // Register Middleware or Event Listeners here
        // Register Event Listeners for Order Model
        // We only listen to updated because 'grand_total' is set in a second save() call during order creation.
        // The listener will distinguish between 'Order Placed' (grand_total set) and 'Status Change'.
        \App\Models\Order::updated(function ($order) {
            $listener = app(\Addons\Bizbot\Listeners\BizbotOrderListener::class);
            $listener->handleOrderUpdated($order);
        });
        
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Addons\Bizbot\Console\Commands\CheckAbandonedCarts::class,
                \Addons\Bizbot\Console\Commands\CheckLicense::class,
            ]);
        }

        // Register Middleware for Admin Menu Injection
        $router = $this->app['router'];
        $router->pushMiddlewareToGroup('web', \Addons\Bizbot\Http\Middleware\InjectAdminMenu::class);

        // Share License Status with All Bizbot Views
        \Illuminate\Support\Facades\View::composer('bizbot::*', function ($view) {
            $licenseService = app(\Addons\Bizbot\Services\BizbotLicenseService::class);
            $view->with('bizbot_license_status', $licenseService->isValid() ? 'valid' : 'invalid');
        });
    }
}
