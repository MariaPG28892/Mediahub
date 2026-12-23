<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ComparteCatalogo;
use App\Http\Controllers\Concerns\GestionaContenidoOculto;
use App\Models\EpisodioVisto;
use App\Models\ResenaSerie;
use App\Models\Serie;
use App\Services\CatalogoSync;
use App\Services\TmdbService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class SerieController extends Controller
{
    use ComparteCatalogo, GestionaContenidoOculto;

    /**
     * Función index, para mostrar el catálogo de las series
     */
    public function index(TmdbService $tmdb, Request $request)
    {
        $listas = $this->listasDelUsuario('serie', 'series');
        $series = $this->paginarCatalogoTmdb($request, 'serie', fn ($i) => $tmdb->getSeriesPopulares($i, $this->ordenSolicitado($request)));

        return view('serie.index', compact('series', 'listas'));
    }

    /**
     * Función para buscar una serie por su nombre
     */
    public function buscarSerie(TmdbService $tmdb, Request $request)
    {
        $listas = $this->listasDelUsuario('serie', 'series');
        $query = $request->query('q');

        if (!$query) {
            return redirect()->route('inicio_series');
        }

        $data = $tmdb->buscarSeries($query, $request->query('page', 1));
        $series = $this->paginarBusquedaTmdb($request, 'serie', $data);

        return view('serie.index', compact('series', 'query', 'listas'));
    }

    /**
     * Función para filtrar series por género.
     */
    public function filtrarPorGenero(TmdbService $tmdb, Request $request, $genero)
    {
        $listas = $this->listasDelUsuario('serie', 'series');
        $series = $this->paginarCatalogoTmdb(
            $request, 'serie',
            fn ($i) => $tmdb->getSeriesPorGenero($genero, $i, $this->ordenSolicitado($request)),
            route('series_genero', $genero)
        );

        return view('serie.index', compact('series', 'genero', 'listas'));
    }

    /**
     * Función donde vemos los detalles de las series y las reseñas también.
     */
    public function verDetallesSerie($id)
    {
        $usuario = Auth::user();

        $listas = $this->listasDelUsuario('serie', 'series');
        $serie = app(TmdbService::class)->getSerie($id);
        abort_if(empty($serie), 503, 'No se pudo cargar la serie, inténtalo de nuevo.');

        if (!empty($serie['first_air_date'])) {
            $serie['first_air_date'] = Carbon::parse($serie['first_air_date'])
                ->format('d/m/Y');
        }

        $serie['vote_average'] = number_format($serie['vote_average'] ?? 0, 1);
        //actores
        $creditos = app(TmdbService::class)->getCreditosSerie($id);
        $actores = array_slice($creditos['cast'] ?? [], 0, 12);
        $trailer = app(TmdbService::class)->claveTrailer($serie);
        $proveedores = app(TmdbService::class)->proveedores($serie);
        $recomendadas = app(TmdbService::class)->recomendadas($serie, $this->idsOcultos('serie'));
        $temporadas = collect($serie['seasons'] ?? [])
            ->where('season_number', '>', 0)
            ->map(fn ($t) => [
                'numero' => $t['season_number'],
                'nombre' => $t['name'] ?? 'Temporada',
                'episodios' => $t['episode_count'] ?? 0,
                'anio' => !empty($t['air_date']) ? substr($t['air_date'], 0, 4) : null,
                'poster' => $t['poster_path'] ?? null,
            ])
            ->values();
        $creadores = collect($serie['created_by'] ?? [])->pluck('name')->take(3)->all();
        //estado de la serie
        $serieBD = Serie::where('tmdb_id', $id)->first();
        $estado = null;
        $puntuacion = null;

        if ($usuario && $serieBD) {
            $relacion = $usuario->series()
                ->withPivot('estado', 'puntuacion')
                ->where('serie_id', $serieBD->id)
                ->first();

            if ($relacion) {
                $estado = $relacion->pivot->estado;
                $puntuacion = $relacion->pivot->puntuacion;
            }
        }
        //Generos
        $generosBD = [];
        if ($serieBD) {
            $generosBD = $serieBD->generos()
                ->pluck('nombre');
        }
        ['resenas' => $resenas, 'miResena' => $miResena, 'resumen' => $resumenResenas, 'lista' => $listaResenas] = app(\App\Services\ResenasFicha::class)
            ->datos(ResenaSerie::class, 'serie_id', $serieBD?->id, $serieBD?->usuarios(), $usuario, 'serie', request()->only('orden', 'mostrar'));

        $seguimiento = $this->seguimiento($usuario, $serieBD, $temporadas);

        $oculta = $this->estaOculto('serie', $id, $usuario);

        return view('serie.detalle-serie', compact('seguimiento', 'proveedores', 'recomendadas', 'trailer', 'temporadas', 'creadores', 'serie','actores','estado','puntuacion','serieBD','generosBD','resenas','miResena','resumenResenas','listaResenas','listas', 'oculta'));
    }

     /**
     * Función para marcar el estado de la serie. Aqui es donde guardamos la serie en nuestra base de datos
    */ 
    public function guardarEstadoSerie(Request $request)
    {
        $usuario = Auth::user();

        if (!$usuario) {
            return redirect()->route('login');
        }

        $request->validate([
            'serie_id' => 'required',
            'estado' => 'required|in:pendiente,vista,favorito'
        ]);

        $serie = app(CatalogoSync::class)->serie($request->serie_id);

        $pivotActual = $usuario->series()
            ->where('serie_id', $serie->id)
            ->first()?->pivot;

        $usuario->series()->syncWithoutDetaching([
            $serie->id => [
                'estado' => $request->estado,
                'puntuacion' => $pivotActual->puntuacion ?? null
            ]
        ]);

        if ($request->boolean('volver')) {
            return back()->with('mensaje', 'Serie guardada correctamente');
        }

        return redirect()
            ->route('ver_detalle_serie', $request->serie_id)
            ->with('mensaje', 'Serie guardada correctamente');
    }

    /**
     * Función para guardar la puntuación que pone el usuario, aquí también hacemos que se guarde la película en la base de datos
     */
    public function guardarRatingSerie(Request $request)
    {
        $usuario = Auth::user();

        if (!$usuario) {
            return redirect()->route('login');
        }

        $request->validate([
            'serie_id' => 'required',
            'puntuacion' => 'required|integer|min:1|max:5'
        ]);

        $serie = app(CatalogoSync::class)->serie($request->serie_id);
        $pivotActual = $usuario->series()->where('serie_id', $serie->id)->first()?->pivot;
        $usuario->series()->syncWithoutDetaching([
            $serie->id => [
                'puntuacion' => $request->puntuacion,
                'estado' => $pivotActual->estado ?? 'vista'
            ]
        ]);

        return redirect()->route('ver_detalle_serie', $request->serie_id)->with('mensaje', 'Puntuación guardada correctamente');
    }

    /**
     * Función para guardar una película en una lista personalizada por el usuario. Aquí también guardamoslos datos en la base de datos
     */
    public function guardarSerieEnLista(Request $request)
    {
        $usuario = Auth::user();

        if (!$usuario) {
            return redirect()->route('login');
        }

        $request->validate([
            'serie_id' => 'required',
            'lista_id' => 'required'
        ]);

        $serie = app(CatalogoSync::class)->serie($request->serie_id);

        if (in_array($request->lista_id, ['pendiente', 'vista', 'favorito'])) {

            $pivotActual = $usuario->series()->where('serie_id', $serie->id)->first()?->pivot;
            $usuario->series()->syncWithoutDetaching([
                $serie->id => [
                    'estado' => $request->lista_id,
                    'puntuacion' => $pivotActual->puntuacion ?? null
                ]
            ]);

        } else {

            $lista = $usuario->listas()->where('tipo', 'serie')->findOrFail($request->lista_id);
            $lista->series()->syncWithoutDetaching([
                $serie->id
            ]);
        }

        return redirect()->back()->with('mensaje', 'Serie añadida correctamente');
    }

    public function ocultarSerie(Request $request)
    {
        return $this->cambiarVisibilidad($request, 'serie', 'serie_id', false, 'Serie oculta correctamente');
    }

    public function mostrarSerie(Request $request)
    {
        return $this->cambiarVisibilidad($request, 'serie', 'serie_id', true, 'Serie visible correctamente');
    }


    /**
     * Progreso del usuario en la serie: episodios vistos por temporada, total y siguiente episodio por ver.
     * $temporadas son las de la ficha (sin especiales), con 'numero' y 'episodios'.
     */
    private function seguimiento($usuario, ?Serie $serieBD, $temporadas): array
    {
        $vistos = ($usuario && $serieBD)
            ? EpisodioVisto::where('user_id', $usuario->id)->where('serie_id', $serieBD->id)->get()
                ->groupBy('temporada')->map(fn ($g) => $g->pluck('episodio')->all())
            : collect();

        $porTemporada = [];
        $total = 0;
        $vistosTotal = 0;
        $siguiente = null;

        foreach ($temporadas as $t) {
            $numero = $t['numero'];
            $episodios = (int) $t['episodios'];
            $vistosTemporada = array_values(array_filter($vistos[$numero] ?? [], fn ($e) => $e >= 1 && $e <= $episodios));

            $porTemporada[$numero] = ['vistos' => $vistosTemporada, 'total' => $episodios];
            $total += $episodios;
            $vistosTotal += count($vistosTemporada);

            if ($siguiente === null && count($vistosTemporada) < $episodios) {
                for ($e = 1; $e <= $episodios; $e++) {
                    if (!in_array($e, $vistosTemporada)) {
                        $siguiente = ['temporada' => $numero, 'episodio' => $e];
                        break;
                    }
                }
            }
        }

        return compact('porTemporada', 'total', 'vistosTotal', 'siguiente');
    }

    /**
     * Guarda los episodios vistos de una temporada: los marcados (guardar), todos o ninguno.
     * Si con eso la serie queda completa, pasa a "vista" (salvo que sea favorita).
     */
    public function guardarEpisodios(Request $request, $id)
    {
        $usuario = Auth::user();

        $datos = $request->validate([
            'temporada' => 'required|integer|min:1|max:200',
            'accion' => 'required|in:guardar,todos,ninguno',
            'episodios' => 'nullable|array',
            'episodios.*' => 'integer|min:1|max:5000',
        ]);

        $this->estaOculto('serie', $id, $usuario);

        $serieApi = app(TmdbService::class)->getSerie($id);
        abort_if(empty($serieApi), 503, 'No se pudo cargar la serie, inténtalo de nuevo.');

        // episodios por temporada según TMDB (sin especiales)
        $totales = collect($serieApi['seasons'] ?? [])
            ->where('season_number', '>', 0)
            ->mapWithKeys(fn ($t) => [(int) $t['season_number'] => (int) ($t['episode_count'] ?? 0)]);

        $temporada = (int) $datos['temporada'];
        abort_unless($totales->has($temporada), 404);
        $total = $totales[$temporada];

        $marcados = match ($datos['accion']) {
            'todos' => $total > 0 ? range(1, $total) : [],
            'ninguno' => [],
            default => collect($datos['episodios'] ?? [])->map(fn ($e) => (int) $e)
                ->filter(fn ($e) => $e >= 1 && $e <= $total)->unique()->values()->all(),
        };

        $serie = app(CatalogoSync::class)->serie($id);

        DB::transaction(function () use ($usuario, $serie, $temporada, $marcados) {
            EpisodioVisto::where('user_id', $usuario->id)->where('serie_id', $serie->id)
                ->where('temporada', $temporada)->whereNotIn('episodio', $marcados)->delete();

            if ($marcados) {
                $ahora = now();
                EpisodioVisto::upsert(
                    array_map(fn ($e) => [
                        'user_id' => $usuario->id, 'serie_id' => $serie->id, 'temporada' => $temporada,
                        'episodio' => $e, 'created_at' => $ahora, 'updated_at' => $ahora,
                    ], $marcados),
                    ['user_id', 'serie_id', 'temporada', 'episodio'],
                    ['updated_at']
                );
            }
        });

        // ¿serie completa? solo cuentan los episodios que existen según TMDB
        $vistosTotal = EpisodioVisto::where('user_id', $usuario->id)->where('serie_id', $serie->id)->get()
            ->filter(fn ($v) => $totales->has($v->temporada) && $v->episodio <= $totales[$v->temporada])->count();
        $completa = $totales->sum() > 0 && $vistosTotal >= $totales->sum();

        $mensaje = 'Seguimiento guardado';
        if ($completa) {
            $pivot = $usuario->series()->where('serie_id', $serie->id)->first()?->pivot;
            if (($pivot->estado ?? null) !== 'favorito') {
                $usuario->series()->syncWithoutDetaching([
                    $serie->id => ['estado' => 'vista', 'puntuacion' => $pivot->puntuacion ?? null],
                ]);
                $mensaje .= ': has completado la serie y la hemos marcado como vista';
            }
        }

        return redirect(route('ver_detalle_serie', $id) . '#seguimiento')->with('mensaje', $mensaje);
    }
}
