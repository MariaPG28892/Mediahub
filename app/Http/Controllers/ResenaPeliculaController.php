<?php

namespace App\Http\Controllers;

use App\Models\Pelicula;
use App\Models\ResenaPelicula;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\CatalogoSync;

class ResenaPeliculaController extends Controller
{
    /**
     * Función para mostrar el listado de reseñas aprobadas del usuario.
     */
    public function index()
    {
        $user = Auth::user();

        $resenas = ResenaPelicula::with('pelicula')
            ->where('user_id', $user->id)
            ->where('aprobada', true)
            ->orderByDesc('created_at')
            ->get();

        return view('resena.index_peliculas', compact('resenas'));
    }

    /**
     * Función para guardar reseña
     */
    public function guardarResena(Request $request)
    {
        // Usuario autenticado
        $usuario = Auth::user();

        $request->validate([
            'pelicula_id' => 'required',
            'contenido' => 'required|string|min:3|max:1000',
        ]);

        // Guardar o actualizar película en mi base de datos para luego usarla en el perfil desde ahí
        $pelicula = app(CatalogoSync::class)->pelicula($request->pelicula_id);

        // Guardar reseña
        ResenaPelicula::create([
            'user_id' => $usuario->id,
            'pelicula_id' => $pelicula->id,
            'contenido' => $request->contenido,
            'aprobada' => false
        ]);

        return redirect()->route('ver_detalle_pelicula', $request->pelicula_id)->with('mensaje', 'Reseña enviada correctamente y pendiente de aprobación');
    }

    /**
     * Función para borrar la reseña que ha hecho el usuario
     */
    public function eliminarResena($id)
    {
        $user = Auth::user();
        $resena = ResenaPelicula::where('id', $id)->where('user_id', $user->id)->firstOrFail();
        $resena->delete();

        return redirect()->route('index_resena')->with('success', 'Reseña eliminada correctamente');
    }
}
