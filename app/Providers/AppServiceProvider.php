<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayContract;
use App\Http\Middleware\SetCurrentTenant;
use App\Models\Setting;
use App\Services\PaymentGatewayManager;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayManager::class);

        $this->app->bind(
            PaymentGatewayContract::class,
            fn ($app) => $app->make(PaymentGatewayManager::class)->driver()
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Livewire's own update requests must also be limited to the user's tenant.
        Livewire::addPersistentMiddleware([SetCurrentTenant::class, \App\Http\Middleware\SuperTenantScope::class, \App\Http\Middleware\EnsureTenantActive::class, \App\Http\Middleware\SuperIpAllowlist::class, \App\Http\Middleware\SuperTwoFactor::class]);

        if ($this->app->runningInConsole() && ! Schema::hasTable('settings')) {
            return;
        }

        try {
            if ($appName = Setting::get('app_name')) {
                config(['app.name' => $appName]);
            }
        } catch (\Throwable) {
            // settings table not migrated yet (fresh install) — fall back to config/app.php.
        }
    }
}
