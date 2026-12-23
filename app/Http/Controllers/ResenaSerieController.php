<?php

namespace App\Http\Controllers;

use App\Rules\SinPalabrasProhibidas;
use App\Models\ResenaSerie;
use App\Models\Serie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\CatalogoSync;

class ResenaSerieController extends Controller
{
    /**
     * Listado de reseñas de series del usuario
     */
    public function index()
    {
        $user = Auth::user();
        $resenas = ResenaSerie::with('serie')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get();

        return view('resena.index_series', compact('resenas'));
    }

    /**
     * Función para guardar las reseñas que hace el usuario y guardamos la serie en la base de datos.
     */
    public function guardarResenaSerie(Request $request)
    {
        $usuario = Auth::user();

        $request->validate([
            'serie_id' => 'required',
            'contenido' => ['required', 'string', 'min:3', 'max:1000', new SinPalabrasProhibidas],
        ]);

        $serie = Serie::where('tmdb_id', $request->serie_id)->first();
        if (!$serie) {
            $serie = app(CatalogoSync::class)->serie($request->serie_id);
        }
        //creamos la reseña en la base de datos
        // Una reseña por usuario y serie: si ya existe se actualiza y vuelve a moderación
        $resena = ResenaSerie::firstOrNew(['user_id' => $usuario->id, 'serie_id' => $serie->id]);
        $resena->contenido = $request->contenido;
        $resena->spoiler = $request->boolean('spoiler');
        $resena->aprobada = false;
        $resena->save();

        return redirect()->route('ver_detalle_serie', $request->serie_id)->with('success', 'Reseña enviada correctamente');
    }

    /**
     * Editar la propia reseña desde la ficha. Al cambiar el texto vuelve a quedar pendiente de aprobación.
     */
    public function actualizarResena(Request $request, $id)
    {
        $request->validate(['contenido' => ['required', 'string', 'min:3', 'max:1000', new SinPalabrasProhibidas]]);

        $resena = ResenaSerie::where('id', $id)->where('user_id', Auth::id())->firstOrFail();
        $resena->update(['contenido' => $request->contenido, 'spoiler' => $request->boolean('spoiler'), 'aprobada' => false]);

        return redirect()->back()->with('mensaje', 'Reseña actualizada y pendiente de aprobación');
    }

    /**
     *Función para eliminar la reseña que ha hecho el usuario de una serie
     */
    public function eliminarResena($id)
    {
        $user = Auth::user();

        $resena = ResenaSerie::where('id', $id)->where('user_id', $user->id)->firstOrFail();
        $resena->delete();

        return redirect()->back()->with('success', 'Reseña eliminada correctamente');
    }
}