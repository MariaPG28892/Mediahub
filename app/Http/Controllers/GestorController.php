<?php

namespace App\Http\Controllers;

use App\Models\ContenidoControl;
use App\Models\RegistroAccion;
use App\Services\AvisosModeracion;
use App\Services\BloqueoUsuarios;
use App\Models\ResenaPelicula;
use App\Models\ResenaSerie;
use App\Models\ResenaVideojuego;
use App\Models\User;
use Carbon\Carbon;
use App\Services\TmdbService;
use App\Services\RawgService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GestorController extends Controller
{
    /**
     * Función para sacar los datos en el panel de gestor, aquí pongo un análisis de alguna de las estadísticas 
     * que encontramos en nuestra página tanto de usuarios como de las reseñas.
     */
    public function index()
    {
        $usuariosActivos = User::where('ultimo_login', '>=', Carbon::now()->subDays(7))->count();
        $totalUsuarios = User::count();

        $peliculasPendientes = ResenaPelicula::where('aprobada', false)->count();
        $seriesPendientes = ResenaSerie::where('aprobada', false)->count();
        $videojuegosPendientes = ResenaVideojuego::where('aprobada', false)->count();
        $totalPendientes = $peliculasPendientes + $seriesPendientes + $videojuegosPendientes;

        $ultimasPeliculas = ResenaPelicula::with(['usuario', 'pelicula'])
            ->where('aprobada', false)
            ->latest()
            ->take(3)
            ->get();

        $ultimasSeries = ResenaSerie::with(['usuario', 'serie'])
            ->where('aprobada', false)
            ->latest()
            ->take(3)
            ->get();

        $ultimasVideojuegos = ResenaVideojuego::with(['usuario', 'videojuego'])
            ->where('aprobada', false)
            ->latest()
            ->take(3)
            ->get();

        $denunciasPendientes = \App\Models\DenunciaResena::pendientes()->count();

        return view('gestor.index', compact('denunciasPendientes', 'usuariosActivos', 'totalUsuarios', 'peliculasPendientes', 'seriesPendientes', 'videojuegosPendientes', 'totalPendientes', 'ultimasPeliculas', 'ultimasSeries', 'ultimasVideojuegos'));
    }

    /**
     * Función para buscar las reseñas de las reseñas pendientes de cada una de las categorías.
     */
    public function resenasPendientes()
    {
        $resenas = collect()
            ->merge($this->getPendientes(ResenaPelicula::class, ['pelicula', 'usuario']))
            ->merge($this->getPendientes(ResenaSerie::class, ['serie', 'usuario']))
            ->merge($this->getPendientes(ResenaVideojuego::class, ['videojuego', 'usuario']))
            ->sortByDesc('created_at');

        return view('gestor.gestionar_resenas', compact('resenas'));
    }

    //Función privada para sacar las 
    private function getPendientes($model, $relations)
    {
        return $model::with($relations)
            ->where('aprobada', false)
            ->latest()
            ->get();
    }

    //Reseñas pendientes de películas, series y videojuegos (misma vista compartida)
    public function peliculas()
    {
        return $this->moderacion('peliculas');
    }

    public function series()
    {
        return $this->moderacion('series');
    }

    public function videojuegos()
    {
        return $this->moderacion('videojuegos');
    }

    private function moderacion(string $tipo)
    {
        [$modelo, $relacion] = match ($tipo) {
            'peliculas' => [ResenaPelicula::class, 'pelicula'],
            'series' => [ResenaSerie::class, 'serie'],
            'videojuegos' => [ResenaVideojuego::class, 'videojuego'],
        };

        $resenas = $modelo::with(['usuario', $relacion])->where('aprobada', false)->latest()->paginate(10);

        $pendientes = [
            'peliculas' => ResenaPelicula::where('aprobada', false)->count(),
            'series' => ResenaSerie::where('aprobada', false)->count(),
            'videojuegos' => ResenaVideojuego::where('aprobada', false)->count(),
        ];

        return view('gestor.gestionar_resenas_' . $tipo, compact('resenas', 'tipo', 'relacion', 'pendientes'));
    }

    /**
     * Moderación masiva: aprueba o elimina varias reseñas del mismo tipo a la vez.
     */
    public function masivo(Request $request, $tipo)
    {
        $datos = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
            'accion' => ['required', 'in:aprobar,eliminar'],
        ], [
            'ids.required' => 'Selecciona al menos una reseña.',
            'ids.min' => 'Selecciona al menos una reseña.',
        ]);

        $modelo = match ($tipo) {
            'peliculas' => ResenaPelicula::class,
            'series' => ResenaSerie::class,
            'videojuegos' => ResenaVideojuego::class,
            default => abort(404),
        };

        $consulta = $modelo::whereIn('id', $datos['ids']);

        if ($datos['accion'] === 'aprobar') {
            $porAprobar = (clone $consulta)->where('aprobada', false)->with('usuario')->get();
            $total = (clone $consulta)->where('aprobada', false)->update(['aprobada' => 1]);
            $porAprobar->each(fn ($r) => AvisosModeracion::resenaAprobada($r, $tipo));
            $texto = $total === 1 ? '1 reseña aprobada' : "{$total} reseñas aprobadas";
            if ($total > 0) {
                RegistroAccion::registrar('aprobar_resena', null, "{$total} de {$tipo} (masivo)");
            }
        } else {
            $total = $consulta->with('usuario')->get()->each(function ($r) use ($tipo) {
                AvisosModeracion::resenaEliminada($r, $tipo);
                $r->delete();
            })->count();
            $texto = $total === 1 ? '1 reseña eliminada' : "{$total} reseñas eliminadas";
            if ($total > 0) {
                RegistroAccion::registrar('eliminar_resena', null, "{$total} de {$tipo} (masivo)");
            }
        }

        return back()->with('success', $texto);
    }

    //Función para aprobar reseñas 
    public function aprobar($tipo, $id)
    {
        $resena = $this->buscarResena($tipo, $id);
        if (!$resena){
            return back();
        } 

        $yaAprobada = (bool) $resena->aprobada;
        $resena->update(['aprobada' => 1]);
        if (! $yaAprobada) {
            AvisosModeracion::resenaAprobada($resena, $tipo);
        }

        RegistroAccion::registrar('aprobar_resena', $resena->usuario?->nombre_usuario, "1 reseña de {$tipo}", $resena->user_id);

        return back()->with('success', 'Reseña aprobada');
    }

    /**
     * Función para eliminar las reseñas que el gestor considere necesaia
     */
    public function eliminar($tipo, $id)
    {
        $resena = $this->buscarResena($tipo, $id);

        if (!$resena){
            return back();
        } 
        $autor = $resena->usuario?->nombre_usuario;
        AvisosModeracion::resenaEliminada($resena, $tipo);
        $resena->delete();

        RegistroAccion::registrar('eliminar_resena', $autor, "1 reseña de {$tipo}", $resena->user_id);

        return back()->with('success', 'Reseña rechazada');
    }

    /**
     * Busca la reseña por tipo e id (los ids se repiten entre las tres tablas).
     */
    private function buscarResena($tipo, $id)
    {
        $modelo = match ($tipo) {
            'peliculas' => ResenaPelicula::class,
            'series' => ResenaSerie::class,
            'videojuegos' => ResenaVideojuego::class,
            default => abort(404),
        };

        return $modelo::find($id);
    }

    /**
     * Función para bloquear un usuario, pueden hacerlo tanto el gestor como el administrador.
     */
    public function bloquearUsuario(Request $request, $id)
    {
        $datos = $request->validate(BloqueoUsuarios::reglas());
        $user = User::findOrFail($id);

        //Si es un gestor no puede bloquear a un administrador 
        if ($user->role === 'admin') {
            return back()->with('error', 'No puedes bloquear a un administrador');
        }
        app(BloqueoUsuarios::class)->bloquear($user, (int) ($datos['dias'] ?? 0), $datos['motivo'] ?? null);

        return back()->with('success', BloqueoUsuarios::textoResultado($user->refresh()));
    }

    /**
     * Función para sacar los usuarios y listarlos en las vistas del gestor donde sea necesario.
     */
    public function usuarios(Request $request)
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = in_array($request->query('estado'), ['activo', 'bloqueado'], true) ? $request->query('estado') : null;

        // El gestor no ve ni gestiona a los administradores.
        $usuarios = User::where('role', '!=', 'admin')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nombre_usuario', 'like', "%{$buscar}%")
                ->orWhere('name', 'like', "%{$buscar}%")
                ->orWhere('email', 'like', "%{$buscar}%")))
            ->when($estado, fn ($q) => $q->where('bloqueado', $estado === 'bloqueado'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('gestor.usuarios', compact('usuarios', 'buscar', 'estado'));
    }

    /**
     * Función para desbloquear un usuario. Pueden hacerlo tanto admin como gestor.
     */
    public function desbloquearUsuario($id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return back()->with('error', 'No puedes modificar un administrador');
        }
        app(BloqueoUsuarios::class)->desbloquear($user);

        RegistroAccion::registrar('desbloquear', $user->nombre_usuario, null, $user->id);
        AvisosModeracion::cuentaReactivada($user);

        return back()->with('success', 'Usuario desbloqueado');
    }

    /**
     * Función para ocultar contenido que exportamos de la API y no queremos que este en nuestra app, y podamos tanto 
     * ocultarlo como volver a mostrarlo.
     */
    public function contenidoOculto()
    {
        $ocultos = ContenidoControl::where('visible', false)->orderBy('tipo')->latest()->get();

        foreach ($ocultos as $item) {

            //Películas
            if ($item->tipo === 'pelicula') {

                $data = app(TmdbService::class)->getPelicula($item->api_id);

                $item->titulo = $data['title'] ?? 'Película';
                $item->imagen = isset($data['poster_path']) ? "https://image.tmdb.org/t/p/w300{$data['poster_path']}" : Storage::url('default.png');
            }

            //Series
            if ($item->tipo === 'serie') {

                $data = app(TmdbService::class)->getSerie($item->api_id);

                $item->titulo = $data['name'] ?? 'Serie';
                $item->imagen = isset($data['poster_path']) ? "https://image.tmdb.org/t/p/w300{$data['poster_path']}" : Storage::url('default.png');
            }

            //Videojuegos
            if ($item->tipo === 'videojuego') {

                $data = app(RawgService::class)->getJuego($item->api_id);

                $item->titulo = $data['name'] ?? 'Videojuego';
                $item->imagen = $data['background_image'] ?? Storage::url('default.png');
            }
        }

        return view('gestor.contenido_oculto', compact('ocultos'));
    }

    public function mostrarContenido(Request $request)
    {
        ContenidoControl::where('api_id', $request->id)
            ->where('tipo', $request->tipo)
            ->update(['visible' => true]);

        return back()->with('success', 'Contenido mostrado correctamente');
    }

}