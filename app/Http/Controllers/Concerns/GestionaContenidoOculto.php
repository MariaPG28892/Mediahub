<?php

namespace App\Http\Controllers\Concerns;

use App\Models\ContenidoControl;
use Illuminate\Http\Request;

/**
 * Lo que comparten películas, series y videojuegos para que el gestor pueda ocultar contenido.
 * $tipo es 'pelicula', 'serie' o 'videojuego' (el mismo que se guarda en contenido_control).
 */
trait GestionaContenidoOculto
{
    /** Ids de la API que el gestor ha ocultado. */
    protected function idsOcultos(string $tipo): array
    {
        return ContenidoControl::where('tipo', $tipo)->where('visible', false)->pluck('api_id')->toArray();
    }

    /**
     * Dice si el contenido está oculto. Si lo está, solo gestor y admin pueden verlo (403 para el resto).
     */
    protected function estaOculto(string $tipo, $apiId, $usuario): bool
    {
        $oculta = ContenidoControl::where('tipo', $tipo)
            ->where('api_id', $apiId)
            ->where('visible', false)
            ->exists();

        if ($oculta && (!$usuario || !in_array($usuario->role, ['gestor', 'admin']))) {
            abort(403);
        }

        return $oculta;
    }

    /** Oculta o vuelve a mostrar un contenido. $campo es el nombre del campo del formulario. */
    protected function cambiarVisibilidad(Request $request, string $tipo, string $campo, bool $visible, string $mensaje)
    {
        $request->validate([$campo => 'required']);

        ContenidoControl::updateOrCreate(
            ['tipo' => $tipo, 'api_id' => $request->input($campo)],
            ['visible' => $visible]
        );

        return back()->with('mensaje', $mensaje);
    }
}
