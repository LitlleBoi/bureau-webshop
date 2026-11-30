<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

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
        // Eigen paginering in de stijl van de site (de standaard is Tailwind, dat gebruiken we niet)
        Paginator::defaultView('vendor.pagination.webshop');
        Paginator::defaultSimpleView('vendor.pagination.webshop');
    }
}
