<?php

namespace App\Providers;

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
        // Solo forzar https fuera de local (en Laragon no hay certificado SSL)
        if (! $this->app->environment('local')) {
            URL::forceScheme('https');
        }
    }
}
