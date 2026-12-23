<?php

namespace App\Services;

use App\Models\User;
use App\Models\DenunciaResena;
use App\Models\VotoResena;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

/**
 * Datos de reseñas de una ficha de detalle (película, serie o videojuego):
 * - la reseña del usuario (aunque esté pendiente de aprobación, solo la ve su autor),
 * - las reseñas aprobadas de los demás, con las estrellas que dio cada autor y sus votos "útil",
 *   ordenadas y limitadas según lo que pida el lector,
 * - el resumen: nº de reseñas y nota media de la comunidad.
 */
class ResenasFicha
{
    public const ORDENES = ['recientes' => 'Más recientes', 'utiles' => 'Más útiles', 'nota' => 'Mejor puntuadas'];
    public const POR_PAGINA = 5;

    /**
     * @param class-string $modeloResena   ResenaPelicula, ResenaSerie o ResenaVideojuego
     * @param string       $campo          columna de la reseña que apunta al contenido (pelicula_id...)
     * @param int|null     $contenidoId    id del contenido en nuestra base de datos (null si aún no existe)
     * @param BelongsToMany|null $usuarios relación contenido-usuarios con la puntuación en el pivote
     * @param string       $tipo           pelicula | serie | videojuego (para los votos "útil")
     * @param array        $opciones       'orden' (recientes|utiles|nota) y 'mostrar' (nº de reseñas a enseñar)
     */
    public function datos(string $modeloResena, string $campo, ?int $contenidoId, ?BelongsToMany $usuarios, ?User $usuario, string $tipo = 'pelicula', array $opciones = []): array
    {
        $orden = array_key_exists($opciones['orden'] ?? '', self::ORDENES) ? $opciones['orden'] : 'recientes';
        $mostrar = max(self::POR_PAGINA, min(200, (int) ($opciones['mostrar'] ?? self::POR_PAGINA)));

        $vacio = [
            'resenas' => collect(), 'miResena' => null,
            'resumen' => ['resenas' => 0, 'media' => null, 'votos' => 0],
            'lista' => ['orden' => $orden, 'mostrar' => $mostrar, 'restantes' => 0, 'siguiente' => $mostrar + self::POR_PAGINA],
        ];

        if (!$contenidoId) {
            return $vacio;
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

        // Votos "útil": total por reseña y los que ha dado el propio usuario
        $idsResenas = $aprobadas->pluck('id');
        $votos = $idsResenas->isEmpty()
            ? collect()
            : VotoResena::where('tipo', $tipo)->whereIn('resena_id', $idsResenas)->get();
        $totales = $votos->groupBy('resena_id')->map->count();
        $mios = $usuario ? $votos->where('user_id', $usuario->id)->pluck('resena_id')->flip() : collect();

        $denunciadas = ($usuario && $idsResenas->isNotEmpty())
            ? DenunciaResena::where('user_id', $usuario->id)->where('tipo', $tipo)->whereIn('resena_id', $idsResenas)->pluck('resena_id')->flip()
            : collect();

        $preparar = function ($r) use ($puntuaciones, $totales, $mios, $denunciadas) {
            return $r->setAttribute('puntuacion', $puntuaciones->get($r->user_id))
                ->setAttribute('votos_utiles', (int) $totales->get($r->id, 0))
                ->setAttribute('voto_mio', $mios->has($r->id))
                ->setAttribute('denunciada_mia', $denunciadas->has($r->id));
        };

        if ($miResena) {
            $preparar($miResena);
        }

        // las del propio usuario no se repiten en la lista: salen aparte, arriba
        $otras = $aprobadas->reject(fn ($r) => $miResena && $r->id === $miResena->id)->map($preparar)->values();

        // sortBy es estable: a igualdad se mantiene el orden "más recientes primero"
        $ordenadas = match ($orden) {
            'utiles' => $otras->sortByDesc('votos_utiles'),
            'nota' => $otras->sortByDesc(fn ($r) => (int) $r->puntuacion),
            default => $otras,
        };
        $ordenadas = $ordenadas->values();

        return [
            'resenas' => $ordenadas->take($mostrar)->values(),
            'miResena' => $miResena,
            'resumen' => [
                'resenas' => $aprobadas->count(),
                'media' => $puntuaciones->isNotEmpty() ? round($puntuaciones->avg(), 1) : null,
                'votos' => $puntuaciones->count(),
            ],
            'lista' => [
                'orden' => $orden,
                'mostrar' => $mostrar,
                'restantes' => max(0, $ordenadas->count() - $mostrar),
                'siguiente' => $mostrar + self::POR_PAGINA,
            ],
        ];
    }
}
