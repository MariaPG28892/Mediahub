<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

/**
 * Datos de reseñas de una ficha de detalle (película, serie o videojuego):
 * - la reseña del usuario (aunque esté pendiente de aprobación, solo la ve su autor),
 * - las reseñas aprobadas de los demás, con las estrellas que dio cada autor,
 * - el resumen: nº de reseñas y nota media de la comunidad.
 */
class ResenasFicha
{
    /**
     * @param class-string $modeloResena   ResenaPelicula, ResenaSerie o ResenaVideojuego
     * @param string       $campo          columna de la reseña que apunta al contenido (pelicula_id...)
     * @param int|null     $contenidoId    id del contenido en nuestra base de datos (null si aún no existe)
     * @param BelongsToMany|null $usuarios relación contenido-usuarios con la puntuación en el pivote
     */
    public function datos(string $modeloResena, string $campo, ?int $contenidoId, ?BelongsToMany $usuarios, ?User $usuario): array
    {
        if (!$contenidoId) {
            return ['resenas' => collect(), 'miResena' => null, 'resumen' => ['resenas' => 0, 'media' => null, 'votos' => 0]];
        }

        // Puntuación (1-5) que dio cada usuario a este contenido
        $puntuaciones = $usuarios
            ? $usuarios->withPivot('puntuacion')->get()
                ->mapWithKeys(fn ($u) => [$u->id => $u->pivot->puntuacion])
                ->filter()
            : collect();

        $miResena = $usuario
            ? $modeloResena::where($campo, $contenidoId)->where('user_id', $usuario->id)->with('usuario')->latest()->first()
            : null;

        $aprobadas = $modeloResena::where($campo, $contenidoId)
            ->where('aprobada', true)
            ->with('usuario')
            ->latest()
            ->get();

        $conNota = fn ($r) => $r->setAttribute('puntuacion', $puntuaciones->get($r->user_id));

        $miResena?->setAttribute('puntuacion', $puntuaciones->get($miResena->user_id));

        return [
            // las del propio usuario no se repiten en la lista: salen aparte, arriba
            'resenas' => $aprobadas->reject(fn ($r) => $miResena && $r->id === $miResena->id)->map($conNota)->values(),
            'miResena' => $miResena,
            'resumen' => [
                'resenas' => $aprobadas->count(),
                'media' => $puntuaciones->isNotEmpty() ? round($puntuaciones->avg(), 1) : null,
                'votos' => $puntuaciones->count(),
            ],
        ];
    }
}
