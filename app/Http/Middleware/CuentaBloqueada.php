<?php

namespace App\Http\Middleware;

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
        if (Auth::check() && Auth::user()->bloqueado) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => 'Tu cuenta ha sido bloqueada por un administrador.',
            ]);
        }

        return $next($request);
    }
}
