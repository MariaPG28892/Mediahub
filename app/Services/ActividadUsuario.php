<?php

namespace App\Services;

use App\Models\EpisodioVisto;
use App\Models\Serie;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Datos del perfil que cambian con el uso: "Seguir viendo" (series a medias) y "Actividad reciente".
 * Todo sale de lo que el usuario ya tiene guardado; solo "Seguir viendo" consulta TMDB (con caché) para saber el siguiente episodio.
 */
class ActividadUsuario
{
    public function __construct(private TmdbService $tmdb)
    {
    }

    /**
     * Series con algún episodio marcado y aún sin terminar, la última tocada primero.
     */
    public function seguirViendo(User $usuario, int $max = 4): Collection
    {
        $terminadas = $usuario->series()->wherePivot('estado', 'vista')->pluck('series.id');

        $porSerie = EpisodioVisto::where('user_id', $usuario->id)
            ->whereNotIn('serie_id', $terminadas)
            ->get()
            ->groupBy('serie_id')
            ->sortByDesc(fn ($g) => $g->max('updated_at'))
            ->take($max * 2);

        $series = Serie::whereIn('id', $porSerie->keys())->get()->keyBy('id');

        return $porSerie->map(function ($episodios, $serieId) use ($series) {
            $serie = $series[$serieId] ?? null;
            if (!$serie) {
                return null;
            }

            $temporadas = $this->temporadas($serie);
            $vistos = $episodios->groupBy('temporada')->map(fn ($g) => $g->pluck('episodio')->all());

            if ($temporadas->isNotEmpty()) {
                $total = $temporadas->sum();
                $cuenta = $temporadas->map(fn ($n, $t) => count(array_filter($vistos[$t] ?? [], fn ($e) => $e >= 1 && $e <= $n)))->sum();
                $siguiente = $this->siguiente($temporadas, $vistos);
            } else {
                // Sin datos de TMDB: usamos el total guardado y no sabemos cuál toca después
                $total = (int) $serie->numero_episodios;
                $cuenta = $episodios->count();
                $siguiente = null;
            }

            if ($total > 0 && $cuenta >= $total) {
                return null;
            }

            return [
                'titulo' => $serie->titulo,
                'poster' => 'https://image.tmdb.org/t/p/w500' . $serie->poster,
                'url' => route('ver_detalle_serie', $serie->tmdb_id),
                'vistos' => $cuenta,
                'total' => $total,
                'siguiente' => $siguiente,
            ];
        })->filter()->values()->take($max);
    }

    /**
     * Últimas acciones del usuario mezclando títulos, reseñas y episodios, de más reciente a más antigua.
     */
    public function reciente(User $usuario, int $max = 8): Collection
    {
        $eventos = collect();

        $titulos = [
            ['peliculas', 'ver_detalle_pelicula', 'tmdb_id', 'titulo', 'la película'],
            ['series', 'ver_detalle_serie', 'tmdb_id', 'titulo', 'la serie'],
            ['videojuegos', 'ver_detalle_videojuego', 'rawg_id', 'nombre', 'el videojuego'],
        ];
        foreach ($titulos as [$relacion, $ruta, $campoId, $campoNombre]) {
            foreach ($usuario->$relacion()->orderByPivot('updated_at', 'desc')->limit($max)->get() as $t) {
                $nota = $t->pivot->puntuacion ? ' · ' . $t->pivot->puntuacion . '★' : '';
                $eventos->push([
                    'fecha' => Carbon::parse($t->pivot->updated_at),
                    'icono' => $t->pivot->estado === 'favorito' ? '♥' : ($t->pivot->estado === 'pendiente' ? '＋' : '✓'),
                    'texto' => $this->textoEstado($t->pivot->estado),
                    'titulo' => $t->$campoNombre,
                    'extra' => $nota,
                    'url' => route($ruta, $t->$campoId),
                ]);
            }
        }

        $resenas = [
            [$usuario->resenas()->with('pelicula')->latest()->limit($max)->get(), 'pelicula', 'ver_detalle_pelicula', 'tmdb_id', 'titulo'],
            [$usuario->resenasSeries()->with('serie')->latest()->limit($max)->get(), 'serie', 'ver_detalle_serie', 'tmdb_id', 'titulo'],
            [$usuario->resenasVideojuegos()->with('videojuego')->latest()->limit($max)->get(), 'videojuego', 'ver_detalle_videojuego', 'rawg_id', 'nombre'],
        ];
        foreach ($resenas as [$lista, $relacion, $ruta, $campoId, $campoNombre]) {
            foreach ($lista as $r) {
                if (!$r->$relacion) {
                    continue;
                }
                $eventos->push([
                    'fecha' => Carbon::parse($r->created_at),
                    'icono' => '✎',
                    'texto' => 'Reseñaste',
                    'titulo' => $r->$relacion->$campoNombre,
                    'extra' => $r->aprobada ? '' : ' · pendiente de aprobación',
                    'url' => route($ruta, $r->$relacion->$campoId),
                ]);
            }
        }

        // Episodios: varios del mismo día y serie se resumen en una sola línea
        $episodios = EpisodioVisto::where('user_id', $usuario->id)->with('serie')->latest('updated_at')->limit($max * 10)->get();
        $episodios->groupBy(fn ($e) => $e->serie_id . '|' . Carbon::parse($e->updated_at)->toDateString())
            ->each(function ($grupo) use ($eventos) {
                $serie = $grupo->first()->serie;
                if (!$serie) {
                    return;
                }
                $n = $grupo->count();
                $eventos->push([
                    'fecha' => Carbon::parse($grupo->max('updated_at')),
                    'icono' => '▶',
                    'texto' => $n === 1 ? 'Viste 1 episodio de' : "Viste {$n} episodios de",
                    'titulo' => $serie->titulo,
                    'extra' => '',
                    'url' => route('ver_detalle_serie', $serie->tmdb_id),
                ]);
            });

        return $eventos->sortByDesc('fecha')->take($max)->values()->map(function ($e) {
            $e['cuando'] = $e['fecha']->copy()->locale('es')->diffForHumans();
            $e['iso'] = $e['fecha']->toIso8601String();
            return $e;
        });
    }

    private function textoEstado(string $estado): string
    {
        return match ($estado) {
            'pendiente' => 'Añadiste a pendientes',
            'vista' => 'Marcaste como vista',
            'jugado' => 'Marcaste como jugado',
            'favorito' => 'Añadiste a favoritos',
            default => 'Actualizaste',
        };
    }

    /** Episodios por temporada (sin especiales) según TMDB; vacío si no hay datos. @return Collection<int,int> */
    private function temporadas(Serie $serie): Collection
    {
        $detalle = $this->tmdb->getSerie($serie->tmdb_id);

        return collect($detalle['seasons'] ?? [])
            ->where('season_number', '>', 0)
            ->mapWithKeys(fn ($t) => [(int) $t['season_number'] => (int) ($t['episode_count'] ?? 0)]);
    }

    private function siguiente(Collection $temporadas, Collection $vistos): ?string
    {
        foreach ($temporadas as $numero => $episodios) {
            for ($e = 1; $e <= $episodios; $e++) {
                if (!in_array($e, $vistos[$numero] ?? [])) {
                    return "T{$numero} · E{$e}";
                }
            }
        }

        return null;
    }
}
