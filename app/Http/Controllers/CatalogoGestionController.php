<?php

namespace App\Http\Controllers;

use App\Models\ContenidoControl;
use App\Models\Pelicula;
use App\Models\ResenaPelicula;
use App\Models\ResenaSerie;
use App\Models\ResenaVideojuego;
use App\Models\Serie;
use App\Models\Videojuego;
use Illuminate\Http\Request;

/** Catálogo guardado en MediaHub: buscar títulos, ver su actividad y ocultarlos o mostrarlos. */
class CatalogoGestionController extends Controller
{
    /** tipo => [modelo, campo del título, campo del id de la API, modelo de reseñas, columna de reseñas, campo del formulario, ruta de ficha, icono, nombre] */
    private const TIPOS = [
        'pelicula' => [Pelicula::class, 'titulo', 'tmdb_id', ResenaPelicula::class, 'pelicula_id', 'pelicula_id', 'ver_detalle_pelicula', 'fas fa-film', 'Películas'],
        'serie' => [Serie::class, 'titulo', 'tmdb_id', ResenaSerie::class, 'serie_id', 'serie_id', 'ver_detalle_serie', 'fas fa-video', 'Series'],
        'videojuego' => [Videojuego::class, 'nombre', 'rawg_id', ResenaVideojuego::class, 'videojuego_id', 'videojuego_id', 'ver_detalle_videojuego', 'fas fa-gamepad', 'Videojuegos'],
    ];

    public function index(Request $request)
    {
        $tipo = array_key_exists($request->query('tipo'), self::TIPOS) ? $request->query('tipo') : 'pelicula';
        [$modelo, $campoTitulo, $campoApi, $modeloResena, $columnaResena, $campoForm, $rutaFicha, $icono] = self::TIPOS[$tipo];

        $buscar = trim((string) $request->query('buscar', ''));
        $estado = in_array($request->query('estado'), ['ocultos', 'visibles'], true) ? $request->query('estado') : null;

        $ocultosApi = ContenidoControl::where('tipo', $tipo)->where('visible', false)->pluck('api_id')->all();

        $titulos = $modelo::query()
            ->when($buscar !== '', fn ($q) => $q->where($campoTitulo, 'like', "%{$buscar}%"))
            ->when($estado === 'ocultos', fn ($q) => $q->whereIn($campoApi, $ocultosApi))
            ->when($estado === 'visibles', fn ($q) => $q->whereNotIn($campoApi, $ocultosApi))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $ids = $titulos->getCollection()->pluck('id');
        $resenas = $modeloResena::whereIn($columnaResena, $ids)->selectRaw("{$columnaResena} as media_id, count(*) as total, sum(case when aprobada = 0 then 1 else 0 end) as pendientes")
            ->groupBy($columnaResena)->get()->keyBy('media_id');

        $titulos->getCollection()->transform(function ($t) use ($campoTitulo, $campoApi, $ocultosApi, $resenas, $tipo) {
            $t->nombre_mostrado = $t->$campoTitulo ?: 'Sin título';
            $t->api = $t->$campoApi;
            $t->oculto = in_array($t->$campoApi, $ocultosApi);
            $t->n_resenas = (int) ($resenas[$t->id]->total ?? 0);
            $t->n_pendientes = (int) ($resenas[$t->id]->pendientes ?? 0);
            $t->imagen = $t->poster
                ? ($tipo === 'videojuego' ? $t->poster : "https://image.tmdb.org/t/p/w154{$t->poster}")
                : asset('images/no-poster.png');

            return $t;
        });

        $totales = collect(self::TIPOS)->map(fn ($c) => $c[0]::count());

        return view('gestor.catalogo', [
            'titulos' => $titulos,
            'tipo' => $tipo,
            'tipos' => self::TIPOS,
            'buscar' => $buscar,
            'estado' => $estado,
            'totales' => $totales,
            'campoForm' => $campoForm,
            'rutaFicha' => $rutaFicha,
            'rutaOcultar' => $tipo . '_ocultar',
            'rutaMostrar' => $tipo . '_mostrar',
            'icono' => $icono,
            'ocultosTotal' => count($ocultosApi),
        ]);
    }
}
