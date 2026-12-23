<?php

namespace App\Http\Controllers;

use App\Rules\SinPalabrasProhibidas;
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
            'contenido' => ['required', 'string', 'min:3', 'max:1000', new SinPalabrasProhibidas],
        ]);

        // Guardar o actualizar película en mi base de datos para luego usarla en el perfil desde ahí
        $pelicula = app(CatalogoSync::class)->pelicula($request->pelicula_id);

        // Una reseña por usuario y película: si ya existe se actualiza y vuelve a moderación
        $resena = ResenaPelicula::firstOrNew(['user_id' => $usuario->id, 'pelicula_id' => $pelicula->id]);
        $resena->contenido = $request->contenido;
        $resena->spoiler = $request->boolean('spoiler');
        $resena->aprobada = false;
        $resena->save();

        return redirect()->route('ver_detalle_pelicula', $request->pelicula_id)->with('mensaje', 'Reseña enviada correctamente y pendiente de aprobación');
    }

    /**
     * Editar la propia reseña desde la ficha. Al cambiar el texto vuelve a quedar pendiente de aprobación.
     */
    public function actualizarResena(Request $request, $id)
    {
        $request->validate(['contenido' => ['required', 'string', 'min:3', 'max:1000', new SinPalabrasProhibidas]]);

        $resena = ResenaPelicula::where('id', $id)->where('user_id', Auth::id())->firstOrFail();
        $resena->update(['contenido' => $request->contenido, 'spoiler' => $request->boolean('spoiler'), 'aprobada' => false]);

        return redirect()->back()->with('mensaje', 'Reseña actualizada y pendiente de aprobación');
    }

    /**
     * Función para borrar la reseña que ha hecho el usuario
     */
    public function eliminarResena(Request $request, $id)
    {
        $user = Auth::user();
        $resena = ResenaPelicula::where('id', $id)->where('user_id', $user->id)->firstOrFail();
        $resena->delete();

        // Si se borra desde la propia ficha se vuelve a ella
        if ($request->input('origen') === 'ficha') {
            return redirect()->back()->with('success', 'Reseña eliminada correctamente');
        }

        return redirect()->route('index_resena')->with('success', 'Reseña eliminada correctamente');
    }
}
