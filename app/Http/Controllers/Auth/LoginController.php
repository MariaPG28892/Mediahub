<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\BloqueoUsuarios;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\RateLimiter;

class LoginController extends Controller
{
    // Intentos fallidos permitidos y tiempo de espera (en segundos) cuando se superan
    private const MAX_INTENTOS = 5;
    private const ESPERA_SEGUNDOS = 60;

    // Muestra el login. Si hay una espera por exceso de intentos, pasa los segundos que quedan a la vista
    public function mostrarLogin(Request $request)
    {
        $restante = max(0, (int) $request->session()->get('login_bloqueado_hasta', 0) - time());

        return view('login.login', compact('restante'));
    }

    //Registro de usuarios
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'nombre_usuario' => 'required|string|max:255|unique:users,nombre_usuario',
            'email' => 'required|email|unique:users,email',
            'fecha_nacimiento' => 'required|date|before:today',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = new User();
        $user->name = $validated['name'];
        $user->nombre_usuario = $validated['nombre_usuario'];
        $user->email = $validated['email'];
        $user->fecha_nacimiento = $validated['fecha_nacimiento'];
        $user->password = Hash::make($validated['password']);
        $user->role = 'usuario';

        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('inicio')
            ->with('mensaje', 'Registro completado con éxito');
    }

    //Login. Aquí lo he puesto para que si ha sido bloqueado no pueda entrar
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->has('remember');

        // Límite de intentos por email + IP: pasado el máximo hay que esperar un minuto
        $clave = Str::lower($request->input('email')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)) {
            return $this->respuestaBloqueada(RateLimiter::availableIn($clave), $request);
        }

        if (Auth::attempt($credentials, $remember)) {

            RateLimiter::clear($clave);
            $request->session()->forget('login_bloqueado_hasta');

            $request->session()->regenerate();

            $user = Auth::user();

            //Controlar si esta bloqueado
            if ($user->bloqueado && $user->bloqueado_hasta?->isPast()) {
                // El bloqueo temporal ya ha terminado: se reactiva y entra con normalidad.
                app(BloqueoUsuarios::class)->liberarCaducados();
                $user = $user->fresh();
            }

            if ($user->bloqueado) {
                $mensaje = BloqueoUsuarios::mensaje($user);
                Auth::logout();
                return back()->withErrors([
                    'login' => $mensaje
                ]);
            }

            // Guardo el ultimo login para saber si ha tenido un ingreso a la plataforma en menos de 7 días 
            $user->update([
                'ultimo_login' => now()
            ]);

            //Según el rol reedirijo la ruta para el inicio.
            if ($user->role === 'admin') {
                return redirect()->route('inicio');
            }

            if ($user->role === 'gestor') {
                return redirect()->route('inicio');
            }

            return redirect()->route('inicio');
        }

        // Contraseña incorrecta: cuenta como intento fallido
        RateLimiter::hit($clave, self::ESPERA_SEGUNDOS);

        if (RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)) {
            return $this->respuestaBloqueada(RateLimiter::availableIn($clave), $request);
        }

        return back()->withErrors(['login' => 'Email o contraseña incorrectos.',])->withInput();
    }

    // Respuesta cuando se han superado los intentos. Guardo en sesión cuándo termina la espera
    // para que la cuenta atrás de la vista siga correcta aunque se recargue la página.
    private function respuestaBloqueada(int $segundos, Request $request)
    {
        $request->session()->put('login_bloqueado_hasta', time() + $segundos);

        return back()
            ->withErrors(['login' => 'Demasiados intentos fallidos.'])
            ->withInput($request->only('email'));
    }

    // Logout
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}