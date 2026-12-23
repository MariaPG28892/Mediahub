<?php

namespace App\Services;

use App\Models\EpisodioVisto;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Estadísticas del perfil, calculadas con lo que el usuario tiene guardado en nuestra base de datos.
 * "Vistas" incluye las favoritas (y "jugados" las favoritas de videojuegos): un favorito es algo que ya has visto.
 */
class EstadisticasUsuario
{
    /** Los géneros de RAWG vienen en inglés; los traducimos para mezclarlos con los de TMDB. */
    private const GENEROS_JUEGOS = [
        'Action' => 'Acción', 'Adventure' => 'Aventura', 'Arcade' => 'Arcade', 'Board Games' => 'Juegos de mesa',
        'Card' => 'Cartas', 'Casual' => 'Casual', 'Educational' => 'Educativo', 'Family' => 'Familiar',
        'Fighting' => 'Lucha', 'Massively Multiplayer' => 'Multijugador masivo', 'Platformer' => 'Plataformas',
        'Puzzle' => 'Puzles', 'Racing' => 'Carreras', 'RPG' => 'RPG', 'Shooter' => 'Disparos',
        'Simulation' => 'Simulación', 'Sports' => 'Deportes', 'Strategy' => 'Estrategia',
    ];

    public function para(User $usuario): array
    {
        $peliculas = $usuario->peliculas()->with('generos')->get();
        $series = $usuario->series()->with('generos')->get();
        $juegos = $usuario->videojuegos()->get();

        $vistas = fn (Collection $c, string $visto) => $c->filter(fn ($i) => in_array($i->pivot->estado, [$visto, 'favorito']));
        $peliculasVistas = $vistas($peliculas, 'vista');
        $seriesVistas = $vistas($series, 'vista');
        $juegosJugados = $vistas($juegos, 'jugado');

        $todos = $peliculas->concat($series)->concat($juegos);
        $notas = $todos->pluck('pivot.puntuacion')->filter()->map(fn ($n) => (int) $n);

        return [
            'vacio' => $todos->isEmpty(),
            'totales' => [
                ['icono' => 'fa-film', 'valor' => $peliculasVistas->count(), 'texto' => 'películas vistas'],
                ['icono' => 'fa-tv', 'valor' => $seriesVistas->count(), 'texto' => 'series vistas'],
                ['icono' => 'fa-gamepad', 'valor' => $juegosJugados->count(), 'texto' => 'videojuegos jugados'],
                ['icono' => 'fa-play-circle', 'valor' => EpisodioVisto::where('user_id', $usuario->id)->count(), 'texto' => 'episodios vistos'],
                ['icono' => 'fa-bookmark', 'valor' => $todos->filter(fn ($i) => $i->pivot->estado === 'pendiente')->count(), 'texto' => 'pendientes'],
                ['icono' => 'fa-heart', 'valor' => $todos->filter(fn ($i) => $i->pivot->estado === 'favorito')->count(), 'texto' => 'favoritos'],
                ['icono' => 'fa-comment-dots', 'valor' => $usuario->resenas()->count() + $usuario->resenasSeries()->count() + $usuario->resenasVideojuegos()->count(), 'texto' => 'reseñas escritas'],
            ],
            'notaMedia' => $notas->isEmpty() ? null : round($notas->avg(), 1),
            'totalNotas' => $notas->count(),
            'notas' => collect(range(5, 1))->map(fn ($n) => ['nota' => $n, 'cantidad' => $notas->filter(fn ($x) => $x === $n)->count()])->all(),
            'generos' => $this->generos($peliculasVistas, $seriesVistas, $juegosJugados),
            'meses' => $this->meses($todos),
            'mejores' => $this->mejores($peliculas, $series, $juegos),
        ];
    }

    /** El género que más has visto o jugado (null si aún no tienes ninguno). */
    public function generoFavorito(User $usuario): ?string
    {
        $vistas = fn ($c, string $visto) => $c->filter(fn ($i) => in_array($i->pivot->estado, [$visto, 'favorito']));

        return $this->generos(
            $vistas($usuario->peliculas()->with('generos')->get(), 'vista'),
            $vistas($usuario->series()->with('generos')->get(), 'vista'),
            $vistas($usuario->videojuegos()->get(), 'jugado'),
        )[0]['nombre'] ?? null;
    }

    /** Los 6 géneros que más has visto o jugado, con el ancho de su barra respecto al primero. */
    private function generos(Collection $peliculas, Collection $series, Collection $juegos): array
    {
        $nombres = $peliculas->concat($series)->flatMap(fn ($i) => $i->generos->pluck('nombre'))
            ->concat($juegos->flatMap(fn ($j) => collect($j->generos ?? [])->map(fn ($g) => self::GENEROS_JUEGOS[$g] ?? $g)));

        $conteo = $nombres->filter()->countBy()->sortDesc()->take(6);
        $maximo = max(1, (int) $conteo->max());

        return $conteo->map(fn ($n, $nombre) => ['nombre' => $nombre, 'cantidad' => $n, 'porcentaje' => (int) round($n / $maximo * 100)])
            ->values()->all();
    }

    /** Actividad de los últimos 12 meses: títulos cuyo estado o nota cambiaste en cada mes. */
    private function meses(Collection $todos): array
    {
        $inicio = now()->startOfMonth()->subMonths(11);
        $porMes = $todos->groupBy(fn ($i) => Carbon::parse($i->pivot->updated_at)->format('Y-m'))->map->count();

        $meses = collect(range(0, 11))->map(function ($i) use ($inicio, $porMes) {
            $mes = $inicio->copy()->addMonths($i);

            return [
                'etiqueta' => $mes->locale('es')->translatedFormat('M'),
                'completa' => ucfirst($mes->locale('es')->translatedFormat('F Y')),
                'cantidad' => (int) ($porMes[$mes->format('Y-m')] ?? 0),
            ];
        });
        $maximo = max(1, (int) $meses->max('cantidad'));

        return $meses->map(fn ($m) => $m + ['porcentaje' => (int) round($m['cantidad'] / $maximo * 100)])->all();
    }

    /** Hasta 8 títulos con un 5, los últimos que puntuaste primero. */
    private function mejores(Collection $peliculas, Collection $series, Collection $juegos): array
    {
        $cinco = fn (Collection $c, callable $datos) => $c->filter(fn ($i) => (int) $i->pivot->puntuacion === 5)
            ->map(fn ($i) => $datos($i) + ['fecha' => $i->pivot->updated_at]);

        return $cinco($peliculas, fn ($p) => [
                'titulo' => $p->titulo, 'img' => $p->poster_url, 'href' => route('ver_detalle_pelicula', $p->tmdb_id), 'tipo' => 'Película',
            ])
            ->concat($cinco($series, fn ($s) => [
                'titulo' => $s->titulo, 'img' => $s->poster ? 'https://image.tmdb.org/t/p/w342' . $s->poster : null,
                'href' => route('ver_detalle_serie', $s->tmdb_id), 'tipo' => 'Serie',
            ]))
            ->concat($cinco($juegos, fn ($j) => [
                'titulo' => $j->nombre, 'img' => $j->poster, 'href' => route('ver_detalle_videojuego', $j->rawg_id), 'tipo' => 'Videojuego',
            ]))
            ->filter(fn ($m) => !empty($m['img']))
            ->sortByDesc('fecha')->take(8)->values()->all();
    }
}
