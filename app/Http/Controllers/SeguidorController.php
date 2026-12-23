<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class SeguidorController extends Controller
{
    public function seguir(int $id)
    {
        $usuario = User::findOrFail($id);

        if ($usuario->id === Auth::id()) {
            return back()->with('error', 'No puedes seguirte a ti mismo.');
        }

        Auth::user()->siguiendo()->syncWithoutDetaching([$usuario->id]);

        return back()->with('success', 'Ahora sigues a ' . $usuario->nombre_usuario . '.');
    }

    public function dejarDeSeguir(int $id)
    {
        $usuario = User::findOrFail($id);
        Auth::user()->siguiendo()->detach($usuario->id);

        return back()->with('success', 'Has dejado de seguir a ' . $usuario->nombre_usuario . '.');
    }
}
