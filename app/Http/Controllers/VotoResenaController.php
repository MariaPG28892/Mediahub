<?php

namespace App\Http\Controllers;

use App\Models\ResenaPelicula;
use App\Models\ResenaSerie;
use App\Models\ResenaVideojuego;
use App\Models\VotoResena;
use Illuminate\Support\Facades\Auth;

class VotoResenaController extends Controller
{
    private const MODELOS = [
        'pelicula' => ResenaPelicula::class,
        'serie' => ResenaSerie::class,
        'videojuego' => ResenaVideojuego::class,
    ];

    /**
     * Marca o quita el voto "útil" a una reseña publicada de otra persona.
     * Si ya había votado, el segundo clic quita el voto.
     */
    public function alternar(string $tipo, int $id)
    {
        $modelo = self::MODELOS[$tipo] ?? abort(404);
        $resena = $modelo::where('id', $id)->where('aprobada', true)->firstOrFail();

        // No se puede votar la propia reseña
        if ($resena->user_id === Auth::id()) {
            abort(403);
        }

        $voto = VotoResena::where(['user_id' => Auth::id(), 'tipo' => $tipo, 'resena_id' => $id]);

        if ($voto->exists()) {
            $voto->delete();
        } else {
            VotoResena::create(['user_id' => Auth::id(), 'tipo' => $tipo, 'resena_id' => $id]);
        }

        return redirect()->to(url()->previous() . '#resena-' . $tipo . '-' . $id);
    }
}
