<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-orders', fn ($user) => $user->role === 'admin');
        Gate::define('manage-catalog', fn ($user) => $user->role === 'admin');
        Gate::define('manage-customers', fn ($user) => $user->role === 'admin');
        Gate::define('manage-messages', fn ($user) => $user->role === 'admin');
        Gate::define('shop-as-customer', fn ($user) => $user->role === 'customer');
    }
}
