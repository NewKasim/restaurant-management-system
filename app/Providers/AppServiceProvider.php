<?php

namespace App\Providers;

use App\Policies\KitchenPolicy;
use App\Services\SettingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SettingService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('view-kitchen', [KitchenPolicy::class, 'viewKitchen']);
        Gate::define('print-kot', [KitchenPolicy::class, 'printKot']);
        Gate::define('update-kot', [KitchenPolicy::class, 'updateKot']);
    }
}
