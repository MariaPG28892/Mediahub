<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UsuariosController extends Controller
{
    private const VISTAS = ['buscar', 'siguiendo', 'seguidores'];

    /**
     * Buscador de usuarios y listas de a quién sigues / quién te sigue.
     */
    public function index(Request $request)
    {
        $yo = Auth::user();
        $vista = in_array($request->query('vista'), self::VISTAS, true) ? $request->query('vista') : 'buscar';
        $buscar = trim((string) $request->query('q', ''));
        $buscar = mb_substr($buscar, 0, 60);
        $moderador = in_array($yo->role, ['admin', 'gestor'], true);

        $consulta = match ($vista) {
            'siguiendo' => $yo->siguiendo()->getQuery(),
            'seguidores' => $yo->seguidores()->getQuery(),
            default => User::query()->where('users.id', '!=', $yo->id),
        };

        $consulta->where('users.bloqueado', false);

        if ($vista === 'buscar') {
            // Los perfiles privados no aparecen en la búsqueda (salvo para moderación)
            if (! $moderador) {
                $consulta->where('users.perfil_publico', true);
            }
            if ($buscar !== '') {
                $like = '%' . addcslashes($buscar, '%_\\') . '%';
                $consulta->where('users.nombre_usuario', 'like', $like);
            }
        }

        $usuarios = $consulta
            ->withCount(['seguidores', 'resenas', 'resenasSeries', 'resenasVideojuegos'])
            ->orderBy($vista === 'buscar' && $buscar === '' ? 'users.created_at' : 'users.nombre_usuario', $vista === 'buscar' && $buscar === '' ? 'desc' : 'asc')
            ->paginate(12)
            ->withQueryString();

        return view('perfil.usuarios', [
            'vista' => $vista,
            'buscar' => $buscar,
            'usuarios' => $usuarios,
            'siguiendoIds' => $yo->siguiendo()->pluck('users.id')->all(),
            'totalSiguiendo' => $yo->siguiendo()->where('users.bloqueado', false)->count(),
            'totalSeguidores' => $yo->seguidores()->where('users.bloqueado', false)->count(),
        ]);
    }
}
