<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ComparteCatalogo;
use App\Http\Controllers\Concerns\GestionaContenidoOculto;
use App\Models\ResenaVideojuego;
use App\Models\Videojuego;
use App\Services\CatalogoSync;
use App\Services\RawgService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class VideojuegoController extends Controller
{
    use ComparteCatalogo, GestionaContenidoOculto;

    /**
     * Función para traducir los géneros del select buscados de videojuegos
     */
    private function traducirGeneros($rawg)
    {
        $map = [
            'Action' => 'Acción',
            'Adventure' => 'Aventura',
            'RPG' => 'Rol',
            'Shooter' => 'Disparos',
            'Strategy' => 'Estrategia',
            'Simulation' => 'Simulación',
            'Sports' => 'Deportes',
            'Racing' => 'Carreras',
            'Indie' => 'Indie',
            'Puzzle' => 'Puzzle',
            'Arcade' => 'Arcade',
            'Platformer' => 'Plataformas',
            'Horror' => 'Terror',
            'Survival' => 'Supervivencia',
            'Massively Multiplayer' => 'Multijugador masivo',
            'Family' => 'Familiar',
            'Fighting' => 'Lucha',
            'Board Games' => 'Juegos de mesa',
            'Card' => 'Cartas',
            'Educational' => 'Educativo',
        ];

        $generos = collect($rawg->getGeneros()['results'] ?? [])
            ->map(function ($g) use ($map) {
                return [
                    'id' => $g['id'],
                    'name' => $map[$g['name']] ?? $g['name']
                ];
            })
            ->sortBy('name')
            ->values();

        return $generos;
    }

    /**
     * Función index, para mostrar el catálogo de las videojuegos
     */
    public function index(RawgService $rawg, Request $request)
    {
        
        $usuario = Auth::user();

        $listas = $this->listasDelUsuario('videojuego', 'videojuegos');
        $query = $request->query('q');
        $page = $request->query('page', 1);
        $data = $rawg->getJuegosBonitos($page, $this->ordenSolicitado($request));

        $ocultas = $this->idsOcultos('videojuego');

        $results = collect($data['results'] ?? [])
            ->filter(fn($j) => !empty($j['background_image']))
            ->reject(fn($j) => in_array($j['id'], $ocultas))
            ->values()
            ->take(18);

        //Aquí la paginación la tuve que hacer diferente porque si no se rompía todo.
        $juegos = new LengthAwarePaginator(
            $results,
            $page * 18 + 18,
            18,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query()
            ]
        );

        //Traducir los generos en la función privada, si no sale todo en inglés.
        $generos = $this->traducirGeneros($rawg);
     
        return view('videojuego.index', compact('juegos', 'page', 'generos', 'listas'));
    }


    /**
     * Función para buscar un videojuego por su nombre
     */
    public function buscarVideojuego(RawgService $rawg, Request $request)
    {
        $usuario = Auth::user();

        $listas = $this->listasDelUsuario('videojuego', 'videojuegos');
        $query = $request->query('q');
        $page = $request->query('page', 1);
        $perPage = 18;

        //Si no hay búsqueda nos vamos al index
        if (!$query) {
            return redirect()->route('inicio_videojuegos');
        }

        //Videojuegos ocultos en mi base de datos
        $ocultos = $this->idsOcultos('videojuego');

        //Función de RAWG service
        $data = $rawg->buscarJuegos($query, $page);

        $results = collect($data['results'] ?? [])
            //Quitamos los que no tienen imagen
            ->filter(fn($j) => !empty($j['background_image']))

            //Quitamos los videojuegos ocultos
            ->reject(function ($juego) use ($ocultos) {
                return in_array($juego['id'], $ocultos);
            })

            ->values()
            ->take($perPage);

        //Paginación
        $total = ($page * $perPage) + $perPage;

        $juegos = new LengthAwarePaginator(
            $results,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query()
            ]
        );

        //Traducimos géneros
        $generos = $this->traducirGeneros($rawg);

        return view('videojuego.index', compact('juegos', 'query', 'generos', 'listas'));
    }

    /**
     * Función para filtrar videojuegos por género.
     */
    public function filtrarPorGenero(RawgService $rawg, Request $request, $generoId)
    {
        $usuario = Auth::user();

        $listas = $this->listasDelUsuario('videojuego', 'videojuegos');
        $query = $request->query('q');
        $page = $request->query('page', 1);
        $perPage = 18;

        //Videojuegos ocultos en mi base de dats
        $ocultos = $this->idsOcultos('videojuego');

        //Función de RAWG service
        $data = $rawg->getJuegosPorGenero($generoId, $page, $this->ordenSolicitado($request));

        $results = collect($data['results'] ?? [])
            //Quitamos los que no tienen imagen
            ->filter(fn($j) => !empty($j['background_image']))

            //Quitamos los videojuegos ocultos
            ->reject(function ($juego) use ($ocultos) {
                return in_array($juego['id'], $ocultos);
            })

            ->values()
            ->take($perPage);

        //Paginación
        $total = ($page * $perPage) + $perPage;

        $juegos = new LengthAwarePaginator(
            $results,
            $total,
            $perPage,
            $page,
            [
                'path' => route('videojuegos_genero', $generoId),
                'query' => $request->query()
            ]
        );

        //Traducimos géneros
        $generos = $this->traducirGeneros($rawg);

        return view('videojuego.index', compact('juegos', 'generoId', 'query', 'generos', 'listas'));
    }

    /**
     * Función donde vemos los detalles de los videojuegos y las reseñas también.
     */
    public function verDetallesJuego($id, RawgService $rawgService)
    {
        $usuario = Auth::user();

        $juegoBD = Videojuego::where('rawg_id', $id)->first();

        $juego = $rawgService->getJuego($id);
        abort_if(empty($juego), 503, 'No se pudo cargar el videojuego, inténtalo de nuevo.');
        if (!empty($juego['released'])) {
            $juego['released'] = Carbon::parse($juego['released'])->format('d/m/Y');
        }
        $juego['rating'] = number_format($juego['rating'] ?? 0, 1);

        //Plataformas
        $plataformas = collect($juego['platforms'] ?? [])
            ->take(5)
            ->map(function ($item) {
                return [
                    'name' => $item['platform']['name'] ?? '',
                    'slug' => $item['platform']['slug'] ?? '',
                ];
            });

        $capturas = collect($rawgService->getCapturas($id))->pluck('image')->filter()->take(8)->values();
        $ficha = [
            'Desarrolladora' => collect($juego['developers'] ?? [])->pluck('name')->take(3)->implode(', ') ?: null,
            'Editora' => collect($juego['publishers'] ?? [])->pluck('name')->take(3)->implode(', ') ?: null,
            'Metacritic' => !empty($juego['metacritic']) ? $juego['metacritic'] . '/100' : null,
            'Tiempo de juego' => !empty($juego['playtime']) ? $juego['playtime'] . ' h de media' : null,
        ];
        $etiquetas = collect($juego['tags'] ?? [])->pluck('name')->take(10)->all();

        //Estado del videojuego
        $estado = null;
        $puntuacion = null;
        if ($usuario && $juegoBD) {
            $relacion = $usuario->videojuegos()->where('videojuego_id', $juegoBD->id)->first();
            if ($relacion) {
                $estado = $relacion->pivot->estado;
                $puntuacion = $relacion->pivot->puntuacion;
            }
        }

        // Reseñas aprobadas (y la propia del usuario aunque esté pendiente), con el resumen
        ['resenas' => $resenas, 'miResena' => $miResena, 'resumen' => $resumenResenas, 'lista' => $listaResenas] = app(\App\Services\ResenasFicha::class)
            ->datos(ResenaVideojuego::class, 'videojuego_id', $juegoBD?->id, $juegoBD?->users(), $usuario, 'videojuego', request()->only('orden', 'mostrar'));

        $oculta = $this->estaOculto('videojuego', $id, $usuario);

        //Listas
        $listas = $this->listasDelUsuario('videojuego', 'videojuegos');

        return view('videojuego.detalle-videojuego', compact('capturas', 'ficha', 'etiquetas', 'juego','plataformas','estado','puntuacion','juegoBD','resenas','miResena','resumenResenas','listaResenas','listas', 'oculta'));
    }

    /**
     * Función para marcar el estado de los videojuegos. Aqui es donde guardamos el videojuego en nuestra base de datos
    */ 
    public function guardarEstadoVideojuego(Request $request)
    {
        $usuario = Auth::user();
        if (!$usuario) return redirect()->route('login');

        $request->validate([
            'videojuego_id' => 'required',
            'estado' => 'required|in:pendiente,jugado,favorito'
        ]);

        $videojuego = app(CatalogoSync::class)->videojuego($request->videojuego_id);
        $pivot = $usuario->videojuegos()->where('videojuego_id', $videojuego->id)->first()?->pivot;
        $usuario->videojuegos()->syncWithoutDetaching([
            $videojuego->id => [
                'estado' => $request->estado,
                'puntuacion' => $pivot->puntuacion ?? null
            ]
        ]);

        return back()->with('mensaje', 'Estado guardado');
    }

    /**
     * Función para guardar la puntuación que pone el usuario, aquí también hacemos que se guarde la película en la base de datos
     */
    public function guardarRatingVideojuego(Request $request)
    {
        $usuario = Auth::user();
        if (!$usuario) return redirect()->route('login');

        $request->validate([
            'videojuego_id' => 'required',
            'puntuacion' => 'required|integer|min:1|max:5'
        ]);

        // Guardar el videojuegp
        $videojuego = app(CatalogoSync::class)->videojuego($request->videojuego_id);
        // Obtener pivot actual
        $pivot = $usuario->videojuegos()->where('videojuego_id', $videojuego->id)->first()?->pivot;
        // Guardar rating sin perder estado
        $usuario->videojuegos()->syncWithoutDetaching([
            $videojuego->id => [
                'puntuacion' => $request->puntuacion,
                'estado' => $pivot->estado ?? 'jugado' 
            ]
        ]);

        return back()->with('mensaje', 'Puntuación guardada');
    }

    /**
     * Función para guardar un videojuego en una lista personalizada por el usuario. Aquí también guardamoslos datos en la base de datos
     */
    public function guardarVideojuegoEnLista(Request $request)
    {
        $usuario = Auth::user();

        if (!$usuario) {
            return redirect()->route('login');
        }

        $request->validate([
            'videojuego_id' => 'required',
            'lista_id' => 'required'
        ]);

        $videojuego = app(CatalogoSync::class)->videojuego($request->videojuego_id);
        if (in_array($request->lista_id, ['pendiente', 'jugado', 'favorito'])) {
            $pivotActual = $usuario->videojuegos()->where('videojuego_id', $videojuego->id)->first()?->pivot;
            $usuario->videojuegos()->syncWithoutDetaching([
                $videojuego->id => [
                    'estado' => $request->lista_id,
                    'puntuacion' => $pivotActual->puntuacion ?? null
                ]
            ]);

        } else {
            $lista = $usuario->listas()->where('tipo', 'videojuego')->where('id', $request->lista_id)->firstOrFail();
            $lista->videojuegos()->syncWithoutDetaching([
                $videojuego->id
            ]);
        }

        return redirect()->back()->with('mensaje', 'Videojuego añadido correctamente');
    }

    public function ocultarVideojuego(Request $request)
    {
        return $this->cambiarVisibilidad($request, 'videojuego', 'videojuego_id', false, 'Videojuego oculto correctamente');
    }

    public function mostrarVideojuego(Request $request)
    {
        return $this->cambiarVisibilidad($request, 'videojuego', 'videojuego_id', true, 'Videojuego visible correctamente');
    }
}