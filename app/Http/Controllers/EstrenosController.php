<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GestionaContenidoOculto;
use App\Services\RawgService;
use App\Services\TmdbService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class EstrenosController extends Controller
{
    use GestionaContenidoOculto;

    /** tipos de la pantalla: clave de la URL => [tipo interno, texto] */
    private const TIPOS = [
        'peliculas' => ['pelicula', 'Películas'],
        'series' => ['serie', 'Series'],
        'videojuegos' => ['videojuego', 'Videojuegos'],
    ];

    /**
     * Próximos estrenos de películas, series o videojuegos, agrupados por mes.
     */
    public function index(Request $request, TmdbService $tmdb, RawgService $rawg)
    {
        $seccion = array_key_exists($request->query('tipo'), self::TIPOS) ? $request->query('tipo') : 'peliculas';
        [$tipo] = self::TIPOS[$seccion];
        $ocultos = $this->idsOcultos($tipo);

        $items = match ($seccion) {
            'peliculas' => collect([1, 2])->flatMap(fn ($p) => $tmdb->getPeliculasProximas($p)['results'] ?? [])
                ->filter(fn ($i) => !empty($i['poster_path']))
                ->map(fn ($i) => [
                    'id' => $i['id'], 'titulo' => $i['title'] ?? 'Sin título', 'fecha' => $i['release_date'] ?? null,
                    'img' => 'https://image.tmdb.org/t/p/w342' . $i['poster_path'], 'texto' => $i['overview'] ?? '',
                    'href' => route('ver_detalle_pelicula', $i['id']),
                ]),
            'series' => collect([1, 2])->flatMap(fn ($p) => $tmdb->getSeriesProximas($p)['results'] ?? [])
                ->filter(fn ($i) => !empty($i['poster_path']))
                ->map(fn ($i) => [
                    'id' => $i['id'], 'titulo' => $i['name'] ?? 'Sin título', 'fecha' => $i['first_air_date'] ?? null,
                    'img' => 'https://image.tmdb.org/t/p/w342' . $i['poster_path'], 'texto' => $i['overview'] ?? '',
                    'href' => route('ver_detalle_serie', $i['id']),
                ]),
            default => collect($rawg->getJuegosProximos()['results'] ?? [])
                ->filter(fn ($i) => !empty($i['background_image']))
                ->map(fn ($i) => [
                    'id' => $i['id'], 'titulo' => $i['name'] ?? 'Sin título', 'fecha' => $i['released'] ?? null,
                    'img' => str_replace('media/', 'media/crop/600/400/', $i['background_image']),
                    'texto' => collect($i['genres'] ?? [])->pluck('name')->take(3)->implode(' · '),
                    'href' => route('ver_detalle_videojuego', $i['id']),
                ]),
        };

        // fuera ocultos, repetidos y sin fecha; los más próximos primero
        $items = $items->reject(fn ($i) => empty($i['fecha']) || in_array($i['id'], $ocultos))
            ->unique('id')
            ->sortBy('fecha')
            ->values();

        $enPendientes = $this->idsPendientes($seccion);

        $meses = $items->groupBy(fn ($i) => substr($i['fecha'], 0, 7))
            ->map(fn ($grupo, $clave) => [
                'titulo' => ucfirst(Carbon::createFromFormat('Y-m-d', $clave . '-01')->locale('es')->translatedFormat('F Y')),
                'items' => $grupo->map(function ($i) use ($enPendientes) {
                    $fecha = Carbon::parse($i['fecha'])->locale('es');

                    return $i + [
                        'dia' => $fecha->format('j'),
                        'mes' => ucfirst($fecha->translatedFormat('M')),
                        'fechaLarga' => $fecha->translatedFormat('j \d\e F \d\e Y'),
                        'pendiente' => in_array($i['id'], $enPendientes),
                    ];
                }),
            ]);

        return view('estrenos.index', [
            'seccion' => $seccion,
            'tipos' => collect(self::TIPOS)->map(fn ($t) => $t[1]),
            'meses' => $meses,
            'total' => $items->count(),
        ]);
    }

    /** ids de la API (TMDB / RAWG) que el usuario ya tiene en pendientes, para no ofrecerlos otra vez. */
    private function idsPendientes(string $seccion): array
    {
        $usuario = Auth::user();

        return match ($seccion) {
            'peliculas' => $usuario->peliculas()->wherePivot('estado', 'pendiente')->pluck('tmdb_id')->all(),
            'series' => $usuario->series()->wherePivot('estado', 'pendiente')->pluck('tmdb_id')->all(),
            default => $usuario->videojuegos()->wherePivot('estado', 'pendiente')->pluck('rawg_id')->all(),
        };
    }
}
