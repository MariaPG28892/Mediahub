<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Desbloquea las cuentas cuyo bloqueo temporal ya ha terminado.
Artisan::command('usuarios:liberar-bloqueos', function () {
    $n = app(\App\Services\BloqueoUsuarios::class)->liberarCaducados();
    $this->info("Cuentas reactivadas: {$n}");
})->purpose('Reactiva las cuentas con bloqueo temporal caducado');

\Illuminate\Support\Facades\Schedule::command('usuarios:liberar-bloqueos')->everyFiveMinutes();
