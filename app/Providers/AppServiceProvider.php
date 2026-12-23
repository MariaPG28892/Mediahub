<?php

namespace App\Providers;

use App\Services\PanelAdmin;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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

        // Avisos sin leer de la campana del navbar (si la tabla aún no existe, no se muestra nada)
        View::composer('layouts.navbar', function ($vista) {
            $vista->with('avisosSinLeer', auth()->check()
                ? (int) rescue(fn () => auth()->user()->unreadNotifications()->count(), 0, false)
                : 0);
        });

        // Contadores de pendientes del menú lateral del panel de gestión
        View::composer('layouts.panel-menu', function ($vista) {
            $vista->with('panelContadores', app(PanelAdmin::class)->contadoresMenu());
        });
    }
}
