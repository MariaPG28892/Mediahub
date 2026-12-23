<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PerfilPublico;
use Illuminate\Support\Facades\Auth;

class PerfilPublicoController extends Controller
{
    /**
     * Perfil de otro usuario. Si ha elegido tenerlo privado solo se ve su cabecera básica.
     */
    public function mostrar(int $id, PerfilPublico $servicio)
    {
        if ($id === Auth::id()) {
            return redirect()->route('perfil_usuario');
        }

        $usuario = User::findOrFail($id);
        $esPublico = (bool) $usuario->perfil_publico;
        $puedeVerTodo = $esPublico || in_array(Auth::user()->role, ['admin', 'gestor'], true);

        return view('perfil.publico', [
            'usuario' => $usuario,
            'esPublico' => $esPublico,
            'datos' => $puedeVerTodo ? $servicio->datos($usuario) : null,
        ]);
    }
}
