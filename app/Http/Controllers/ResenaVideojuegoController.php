<?php

namespace App\Http\Controllers;

use App\Rules\SinPalabrasProhibidas;
use App\Models\ResenaVideojuego;
use App\Models\Videojuego;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\CatalogoSync;

class ResenaVideojuegoController extends Controller
{
    /**
     * Función para mostrar un listado de las reseñas que ha hecho el usuario.
     */
    public function index()
    {
        $user = Auth::user();
        $resenas = ResenaVideojuego::with('videojuego')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get();

        return view('resena.index_videojuegos', compact('resenas'));
    }

    /**
     * Funcion para guardar la rseña que un usuario hace de un videojuego
     */
    public function guardarResenaVideojuego(Request $request)
    {
        $usuario = Auth::user();

        if (!$usuario) return redirect()->route('login');

        $request->validate([
            'videojuego_id' => 'required',
            'contenido' => ['required', 'string', 'min:3', 'max:1000', new SinPalabrasProhibidas],
        ]);

        // Guardar juego o sacarlo de la base de datos
        $videojuego = Videojuego::where('rawg_id', $request->videojuego_id)->first();

        if (!$videojuego) {
            $videojuego = app(CatalogoSync::class)->videojuego($request->videojuego_id);
        }

        //Guardar reseña
        // Una reseña por usuario y juego: si ya existe se actualiza y vuelve a moderación
        $resena = ResenaVideojuego::firstOrNew(['user_id' => $usuario->id, 'videojuego_id' => $videojuego->id]);
        $resena->contenido = $request->contenido;
        $resena->spoiler = $request->boolean('spoiler');
        $resena->aprobada = false;
        $resena->save();

        return redirect()->route('ver_detalle_videojuego', $request->videojuego_id)->with('success', 'Reseña enviada correctamente');
    }

    /**
     * Editar la propia reseña desde la ficha. Al cambiar el texto vuelve a quedar pendiente de aprobación.
     */
    public function actualizarResena(Request $request, $id)
    {
        $request->validate(['contenido' => ['required', 'string', 'min:3', 'max:1000', new SinPalabrasProhibidas]]);

        $resena = ResenaVideojuego::where('id', $id)->where('user_id', Auth::id())->firstOrFail();
        $resena->update(['contenido' => $request->contenido, 'spoiler' => $request->boolean('spoiler'), 'aprobada' => false]);

        return redirect()->back()->with('mensaje', 'Reseña actualizada y pendiente de aprobación');
    }

    /**
     * Función para eliminar una reseña de un videojuego que haya hecho el usuario.
     */
    public function eliminarResenaVideojuego($id)
    {
        $user = Auth::user();

        $resena = ResenaVideojuego::where('id', $id)->where('user_id', $user->id)->firstOrFail();
        $resena->delete();

        return redirect()->back()->with('success', 'Reseña eliminada correctamente');
    }

}
