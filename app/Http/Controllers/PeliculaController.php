<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ComparteCatalogo;
use App\Http\Controllers\Concerns\GestionaContenidoOculto;
use App\Models\Pelicula;
use App\Models\ResenaPelicula;
use App\Services\CatalogoSync;
use App\Services\TmdbService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class PeliculaController extends Controller
{
    use ComparteCatalogo, GestionaContenidoOculto;

    /**
     * Función index, para mostrar el catálogo de las películas
     */
    public function index(TmdbService $tmdb, Request $request)
    {
        $listas = $this->listasDelUsuario('pelicula', 'peliculas');
        $peliculas = $this->paginarCatalogoTmdb($request, 'pelicula', fn ($i) => $tmdb->getPeliculasPopulares($i, $this->ordenSolicitado($request)));

        return view('pelicula.index', compact('peliculas', 'listas'));
    }

    /**
     * Función para buscar una película por su nombre
     */
    public function buscarPelicula(TmdbService $tmdb, Request $request)
    {
        $listas = $this->listasDelUsuario('pelicula', 'peliculas');
        $query = $request->query('q');

        //Si no hay búsqueda se va al index
        if (!$query) {
            return redirect()->route('inicio_peliculas');
        }

        $data = $tmdb->buscarPeliculas($query, $request->query('page', 1));
        $peliculas = $this->paginarBusquedaTmdb($request, 'pelicula', $data);

        return view('pelicula.index', compact('peliculas', 'query', 'listas'));
    }

    /**
     * Función para filtrar películas por género.
     */
    public function filtrarPorGenero(TmdbService $tmdb, Request $request, $genero)
    {
        $listas = $this->listasDelUsuario('pelicula', 'peliculas');
        $peliculas = $this->paginarCatalogoTmdb(
            $request, 'pelicula',
            fn ($i) => $tmdb->getPeliculasPorGenero($genero, $i, $this->ordenSolicitado($request)),
            route('peliculas_genero', $genero)
        );

        return view('pelicula.index', compact('peliculas', 'genero', 'listas'));
    }

    /**
     * Función donde vemos los detalles de las películas y las reseñas también.
     */
    public function verDetallesPelicula($id)
    {
        $usuario = Auth::user();

        $listas = $this->listasDelUsuario('pelicula', 'peliculas');
        //petición a la API
        $pelicula = app(TmdbService::class)->getPelicula($id);
        abort_if(empty($pelicula), 503, 'No se pudo cargar la película, inténtalo de nuevo.');

        //Formatear la fecha
        if (!empty($pelicula['release_date'])) {
            $pelicula['release_date'] = Carbon::parse($pelicula['release_date'])
                ->format('d/m/Y');
        }
        //Poner solo un decimal
        $pelicula['vote_average'] = number_format($pelicula['vote_average'] ?? 0, 1);
        //petición de los actores de la pelicula
        $creditos = app(TmdbService::class)->getCreditosPelicula($id);
        //Solo muestro 5
        $actores = array_slice($creditos['cast'] ?? [], 0, 12);

        $tmdb = app(TmdbService::class);
        $trailer = $tmdb->claveTrailer($pelicula);
        $proveedores = $tmdb->proveedores($pelicula);
        $recomendadas = $tmdb->recomendadas($pelicula, $this->idsOcultos('pelicula'));
        $crew = collect($creditos['crew'] ?? []);
        $equipo = [
            'Dirección' => $crew->where('job', 'Director')->pluck('name')->unique()->take(3)->all(),
            'Guion' => $crew->whereIn('job', ['Screenplay', 'Writer', 'Story'])->pluck('name')->unique()->take(3)->all(),
            'Productoras' => collect($pelicula['production_companies'] ?? [])->pluck('name')->take(3)->all(),
        ];
        $datos = [
            'Título original' => ($pelicula['original_title'] ?? null) !== ($pelicula['title'] ?? null) ? ($pelicula['original_title'] ?? null) : null,
            'Presupuesto' => !empty($pelicula['budget']) ? '$' . number_format($pelicula['budget'], 0, ',', '.') : null,
            'Recaudación' => !empty($pelicula['revenue']) ? '$' . number_format($pelicula['revenue'], 0, ',', '.') : null,
            'Idioma original' => !empty($pelicula['original_language']) ? mb_strtoupper($pelicula['original_language']) : null,
            'Países' => collect($pelicula['production_countries'] ?? [])->pluck('name')->implode(', ') ?: null,
        ];

        //Busca en la base de datos si existe para poder devolver la puntuación y el estado si lo hay
        $peliculaBD = Pelicula::where('tmdb_id', $id)->first();
        $estado = null;
        $puntuacion = null;

        if ($usuario && $peliculaBD) {
            $relacion = $usuario->peliculas()->withPivot('estado', 'puntuacion')->where('pelicula_id', $peliculaBD->id)->first();
            if ($relacion) {
                $estado = $relacion->pivot->estado;
                $puntuacion = $relacion->pivot->puntuacion;
            }
        }

        // Sacamos los generos si están en la base de datos-
        $generosBD = [];

        if ($peliculaBD) {
            $generosBD = $peliculaBD->generos()->pluck('nombre');
        }

        // Reseñas aprobadas (y la propia del usuario aunque esté pendiente), con el resumen
        ['resenas' => $resenas, 'miResena' => $miResena, 'resumen' => $resumenResenas, 'lista' => $listaResenas] = app(\App\Services\ResenasFicha::class)
            ->datos(ResenaPelicula::class, 'pelicula_id', $peliculaBD?->id, $peliculaBD?->usuarios(), $usuario, 'pelicula', request()->only('orden', 'mostrar'));

        //Para que el gestor pueda ocultar el contenido si lo ve necesario (403 para el resto)
        $oculta = $this->estaOculto('pelicula', $id, $usuario);

        return view('pelicula.detalle-pelicula', compact('proveedores', 'recomendadas', 'trailer', 'equipo', 'datos', 'pelicula', 'actores', 'estado', 'puntuacion', 'peliculaBD', 'generosBD', 'resenas', 'miResena', 'resumenResenas', 'listaResenas', 'listas', 'oculta'));
    }

    /**
     * Función para marcar el estado de la pelicula. Aqui es donde guardamos la pelicula en nuestra base de datos
    */ 
    public function guardarEstadoPelicula(Request $request)
    {
        $usuario = Auth::user();
        if (!$usuario) return redirect()->route('login');
        //Validar los datos
        $request->validate([
            'pelicula_id' => 'required',
            'estado' => 'required|in:pendiente,vista,favorito'
        ]);

        //Guardamos la película en la base de datos
        $pelicula = app(CatalogoSync::class)->pelicula($request->pelicula_id);

        $pivot = $usuario->peliculas()->where('pelicula_id', $pelicula->id)->first()?->pivot;
        $usuario->peliculas()->syncWithoutDetaching([
            $pelicula->id => [
                'estado' => $request->estado,
                'puntuacion' => $pivot->puntuacion ?? null
            ]
        ]);

        return back()->with('mensaje', 'Estado actualizado');
    }

    /**
     * Función para guardar la puntuación que pone el usuario, aquí también hacemos que se guarde la película en la base de datos
     */
    public function guardarRating(Request $request)
    {
        $usuario = Auth::user();
        if (!$usuario) return redirect()->route('login');
        //Validación de datos
        $request->validate([
            'pelicula_id' => 'required',
            'puntuacion' => 'required|integer|min:1|max:5'
        ]);

        $pelicula = app(CatalogoSync::class)->pelicula($request->pelicula_id);
        $pivot = $usuario->peliculas()->where('pelicula_id', $pelicula->id)->first()?->pivot;

        //Si el usuario lo puntúa hacemosque automaticamente cambie el estado a vista
        $usuario->peliculas()->syncWithoutDetaching([
            $pelicula->id => [
                'puntuacion' => $request->puntuacion,
                'estado' => $pivot->estado ?? 'vista'
            ]
        ]);

        return back()->with('mensaje', 'Puntuación guardada');
    }

    /**
     * Función para guardar una película en una lista personalizada por el usuario. Aquí también guardamoslos datos en la base de datos
     */
    public function guardarEnLista(Request $request)
    {
        $usuario = Auth::user();
        if (!$usuario) return redirect()->route('login');

        $request->validate([
            'pelicula_id' => 'required',
            'lista_id' => 'required'
        ]);

        $pelicula = app(CatalogoSync::class)->pelicula($request->pelicula_id);

        if (in_array($request->lista_id, ['pendiente', 'vista', 'favorito'])) {

            $pivot = $usuario->peliculas()->where('pelicula_id', $pelicula->id)->first()?->pivot;
            $usuario->peliculas()->syncWithoutDetaching([
                $pelicula->id => [
                    'estado' => $request->lista_id,
                    'puntuacion' => $pivot->puntuacion ?? null
                ]
            ]);

        } else {

            $lista = $usuario->listas()->where('tipo', 'pelicula')->findOrFail($request->lista_id);
            $lista->peliculas()->syncWithoutDetaching([
                $pelicula->id
            ]);
        }

        return back()->with('mensaje', 'Añadido correctamente');
    }

    //Función para que el gestor pueda ocultar el contenido
    public function ocultarPelicula(Request $request)
    {
        return $this->cambiarVisibilidad($request, 'pelicula', 'pelicula_id', false, 'Película oculta correctamente');
    }

    //Función para volver a mostrar la película que hemos ocultado
    public function mostrarPelicula(Request $request)
    {
        return $this->cambiarVisibilidad($request, 'pelicula', 'pelicula_id', true, 'Película visible correctamente');
    }

}

