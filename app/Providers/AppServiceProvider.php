<?php

namespace App\Providers;

use App\Models\Ingredient;
use App\Policies\KitchenPolicy;
use App\Services\SettingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
        Gate::define('view-reports', fn ($user) => $user->can('view reports'));

        // Low stock count badge on the Inventory nav link
        View::composer('layouts.navigation', function ($view) {
            $user = auth()->user();
            $view->with('lowStockCount', $user?->can('manage inventory') ? Ingredient::lowStock()->count() : 0);
        });
    }
}
