<?php

namespace App\Providers;

use App\Mail\Transport\BrevoTransport;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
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
        // Online altijd het ingestelde adres gebruiken in links, zodat niemand via een
        // vervalste Host-header een wachtwoordlink naar een andere website kan laten wijzen
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));
        }

        Mail::extend('brevo', fn () => new BrevoTransport((string) config('services.brevo.key')));

        // Eigen paginering in de stijl van de site (de standaard is Tailwind, dat gebruiken we niet)
        Paginator::defaultView('vendor.pagination.webshop');
        Paginator::defaultSimpleView('vendor.pagination.webshop');
    }
}
