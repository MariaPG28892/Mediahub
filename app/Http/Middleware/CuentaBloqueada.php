<?php

namespace App\Http\Middleware;

use App\Services\BloqueoUsuarios;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Si a un usuario lo bloquean mientras tiene la sesión abierta, le cierra la sesión
 * en su siguiente petición (el login solo comprueba el bloqueo al entrar).
 */
class CuentaBloqueada
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            app(BloqueoUsuarios::class)->liberarCaducadosSiToca();
        }

        // fresh(): si el bloqueo temporal acaba de caducar, la sesión no debe seguir viendo el estado antiguo.
        if (Auth::check() && Auth::user()->bloqueado && Auth::user()->bloqueado_hasta?->isPast()) {
            app(BloqueoUsuarios::class)->liberarCaducados();
            Auth::setUser(Auth::user()->fresh());
        }

        if (Auth::check() && Auth::user()->bloqueado) {
            $mensaje = BloqueoUsuarios::mensaje(Auth::user());

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => $mensaje,
            ]);
        }

        return $next($request);
    }
}
