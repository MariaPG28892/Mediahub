<?php

namespace App\Http\Controllers;

use App\Models\Pelicula;
use App\Services\ActividadUsuario;
use App\Services\EstadisticasUsuario;
use App\Services\LogrosUsuario;
use App\Models\Serie;
use App\Models\Videojuego;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class PerfilController extends Controller
{
    /**
     * Función para el listado del perfil tanto películas, series o videojuegos, como las reseñas y las listas.
     */
    public function index(ActividadUsuario $actividad, LogrosUsuario $logros, EstadisticasUsuario $estadisticas)
    {
        $usuario = Auth::user();

        // Por cada tipo: contadores por estado y los 6 últimos títulos tocados (el listado completo está en "Mis listas")
        $colecciones = [
            $this->coleccion('Películas', 'pelicula_user', $usuario->peliculas(), 'lista_index', 'ver_detalle_pelicula', 'tmdb_id',
                fn ($p) => ['titulo' => $p->titulo, 'poster' => $p->poster_url],
                [['pendiente', 'Pendientes', 'pendientes'], ['vista', 'Vistas', 'vistas'], ['favorito', 'Favoritas', 'favoritos']]),
            $this->coleccion('Series', 'serie_user', $usuario->series(), 'lista_series_index', 'ver_detalle_serie', 'tmdb_id',
                fn ($s) => ['titulo' => $s->titulo, 'poster' => 'https://image.tmdb.org/t/p/w500' . $s->poster],
                [['pendiente', 'Pendientes', 'pendientes'], ['vista', 'Vistas', 'vistas'], ['favorito', 'Favoritas', 'favoritos']]),
            $this->coleccion('Videojuegos', 'videojuego_user', $usuario->videojuegos(), 'lista_videojuegos_index', 'ver_detalle_videojuego', 'rawg_id',
                fn ($j) => ['titulo' => $j->nombre, 'poster' => $j->poster ?: asset('img/no-image.png')],
                [['pendiente', 'Pendientes', 'pendientes'], ['jugado', 'Jugados', 'jugados'], ['favorito', 'Favoritos', 'favoritos']]),
        ];
        // Resumen de reseñas para la tarjeta del perfil (el detalle está en "Mis reseñas")
        $resumenResenas = [
            'peliculas' => ['total' => $usuario->resenas()->count(), 'pendientes' => $usuario->resenas()->count() - $usuario->resenas()->where('aprobada', true)->count()],
            'series' => ['total' => $usuario->resenasSeries()->count(), 'pendientes' => $usuario->resenasSeries()->count() - $usuario->resenasSeries()->where('aprobada', true)->count()],
            'videojuegos' => ['total' => $usuario->resenasVideojuegos()->count(), 'pendientes' => $usuario->resenasVideojuegos()->count() - $usuario->resenasVideojuegos()->where('aprobada', true)->count()],
        ];

        return view('perfil.index', ['usuario' => $usuario, 'colecciones' => $colecciones, 'resumenResenas' => $resumenResenas, 'seguirViendo' => $actividad->seguirViendo($usuario), 'actividadReciente' => $actividad->reciente($usuario), 'meta' => $logros->meta($usuario), 'logros' => $logros->logros($usuario), 'generoFavorito' => $estadisticas->generoFavorito($usuario)]);
    }

    /**
     * Datos de una tarjeta del perfil: total, contadores por estado (con enlace a su lista) y últimos 6 títulos.
     */
    private function coleccion(string $titulo, string $tabla, $relacion, string $rutaLista, string $rutaDetalle, string $campoId, \Closure $datos, array $estados): array
    {
        $porEstado = DB::table($tabla)->where('user_id', Auth::id())
            ->selectRaw('estado, count(*) as n')->groupBy('estado')->pluck('n', 'estado');

        return [
            'titulo' => $titulo,
            'total' => (int) $porEstado->sum(),
            'ruta' => route($rutaLista),
            'estados' => array_map(fn ($e) => [
                'texto' => $e[1],
                'n' => (int) ($porEstado[$e[0]] ?? 0),
                'url' => route($rutaLista, ['tipo' => $e[2]]),
            ], $estados),
            'ultimos' => $relacion->orderByPivot('updated_at', 'desc')->limit(6)->get()->map(
                fn ($m) => $datos($m) + ['url' => route($rutaDetalle, $m->{$campoId})]
            ),
        ];
    }

    /**
     * Guarda (o quita, si se deja vacía) la meta anual de películas.
     */
    public function guardarMeta(Request $request)
    {
        $datos = $request->validate(['meta_peliculas' => 'nullable|integer|min:1|max:1000']);

        Auth::user()->update(['meta_peliculas' => $datos['meta_peliculas'] ?? null]);

        return redirect()->route('perfil_usuario')->with('success', empty($datos['meta_peliculas']) ? 'Meta eliminada' : 'Meta anual guardada');
    }

    /**
     * Página de logros: los descubiertos con su descripción y los que faltan solo como silueta.
     */
    public function logros(LogrosUsuario $logros)
    {
        $todos = collect($logros->logros(Auth::user()));

        return view('perfil.logros', [
            'conseguidos' => $todos->where('conseguido', true)->values(),
            'bloqueados' => $todos->where('conseguido', false)->values(),
        ]);
    }

    /**
     * Cambia la contraseña del usuario pidiendo la actual.
     */
    public function cambiarContrasena(Request $request)
    {
        $request->validate([
            'password_actual' => 'required|current_password',
            'password' => 'required|string|min:6|confirmed|different:password_actual',
        ]);

        Auth::user()->update(['password' => $request->input('password')]);

        return redirect()->route('editar_perfil')->with('success', 'Contraseña actualizada correctamente');
    }

    /**
     * Descarga todos los datos del usuario en un archivo JSON.
     */
    public function exportarDatos()
    {
        $u = Auth::user();
        $fecha = fn ($f) => $f ? Carbon::parse($f)->toDateTimeString() : null;
        $titulos = fn ($relacion, $nombre, $id) => $u->$relacion()->get()->map(fn ($t) => [
            'titulo' => $t->$nombre, $id => $t->$id, 'estado' => $t->pivot->estado,
            'puntuacion' => $t->pivot->puntuacion, 'actualizado' => $fecha($t->pivot->updated_at),
        ])->values();

        $resenas = collect();
        foreach ([['pelicula', $u->resenas(), 'titulo'], ['serie', $u->resenasSeries(), 'titulo'], ['videojuego', $u->resenasVideojuegos(), 'nombre']] as [$tipo, $consulta, $campo]) {
            foreach ($consulta->with($tipo)->get() as $r) {
                $resenas->push(['tipo' => $tipo, 'titulo' => $r->$tipo?->$campo, 'contenido' => $r->contenido, 'spoiler' => (bool) $r->spoiler,
                    'aprobada' => (bool) $r->aprobada, 'fecha' => $fecha($r->created_at)]);
            }
        }

        $datos = [
            'exportado_el' => now()->toDateTimeString(),
            'perfil' => [
                'nombre' => $u->name, 'nombre_usuario' => $u->nombre_usuario, 'email' => $u->email,
                'fecha_nacimiento' => $u->fecha_nacimiento?->format('Y-m-d'), 'telefono' => $u->telefono,
                'frase' => $u->frase, 'biografia' => $u->biografia, 'meta_peliculas_anual' => $u->meta_peliculas,
                'miembro_desde' => $fecha($u->created_at),
            ],
            'peliculas' => $titulos('peliculas', 'titulo', 'tmdb_id'),
            'series' => $titulos('series', 'titulo', 'tmdb_id'),
            'videojuegos' => $titulos('videojuegos', 'nombre', 'rawg_id'),
            'resenas' => $resenas->values(),
            'listas' => $u->listas()->with(['peliculas', 'series', 'videojuegos'])->get()->map(fn ($l) => [
                'nombre' => $l->nombre, 'tipo' => $l->tipo,
                'titulos' => $l->peliculas->pluck('titulo')->concat($l->series->pluck('titulo'))->concat($l->videojuegos->pluck('nombre'))->values(),
            ])->values(),
            'episodios_vistos' => $u->episodiosVistos()->with('serie')->get()->map(fn ($e) => [
                'serie' => $e->serie?->titulo, 'temporada' => $e->temporada, 'episodio' => $e->episodio,
            ])->values(),
        ];

        return response()->streamDownload(
            fn () => print(json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            'mediahub-mis-datos-' . now()->format('Y-m-d') . '.json',
            ['Content-Type' => 'application/json; charset=UTF-8']
        );
    }

    /**
     * Estadísticas del usuario: totales, notas, géneros favoritos y actividad por mes.
     */
    public function estadisticas(EstadisticasUsuario $estadisticas)
    {
        return view('perfil.estadisticas', ['usuario' => Auth::user(), 'datos' => $estadisticas->para(Auth::user())]);
    }

    /**
     * Función para editar el perfil del usuario.
     */
    public function editar()
    {
        $usuario = Auth::user();

        return view('perfil.editar', compact('usuario'));
    }

    /**
     * Función para actualizar el perfil del usuario
     */
    public function actualizar(Request $request)
    {
        $usuario = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario->id)],
            'fecha_nacimiento' => 'nullable|date|before:today',
            'telefono' => 'nullable|string|max:20',
            'biografia' => 'nullable|string',
            'frase' => 'nullable|string|max:100',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->only(['name','email','fecha_nacimiento','telefono','biografia','frase']);

        if ($request->hasFile('foto')) {
            $foto = $request->file('foto');
            if ($foto && $foto->isValid()) {
                //borrar foto anterior si existe
                if (!empty($usuario->foto) && Storage::disk('public')->exists($usuario->foto)) {
                    Storage::disk('public')->delete($usuario->foto);
                }
                //crear nombre seguro
                $extension = $foto->getClientOriginalExtension();
                $nombreFoto = "user_" . $usuario->id . "_" . Carbon::now()->format('YmdHis') . "." . $extension;
                //ruta personalizada
                $ruta = 'usuarios/' . $usuario->id . '/foto/' . $nombreFoto;
                //guardar archivo
                Storage::disk('public')->put($ruta, File::get($foto));
                //guardar en BD
                $data['foto'] = $ruta;
            }
        }

        //actualizar usuario
        $usuario->update($data);

        return redirect()->route('editar_perfil')->with('success', 'Perfil actualizado correctamente');
    }

    /**
     * Función de recomendaciones, recomienda al usuario películas, series o videojuegos basado en generos y puntuacion
     */
    public function recomendaciones()
    {
        $user = Auth::user();

        //Peliculas
        $peliculasUsuario = $user->peliculas()->whereIn('pelicula_user.estado', ['vista', 'favorito'])->get();
        $generosPeliculas = $peliculasUsuario
            ->load('generos')
            ->pluck('generos')
            ->flatten()
            ->pluck('id')
            ->countBy()
            ->sortDesc()
            ->keys();

        $recomendadas = Pelicula::whereHas('generos', function ($q) use ($generosPeliculas) {
                $q->whereIn('generos.id', $generosPeliculas);
            })
            ->whereNotIn('id', $peliculasUsuario->pluck('id'))
            ->inRandomOrder()
            ->take(16)
            ->get();

        //Series
        $seriesUsuario = $user->series()->whereIn('serie_user.estado', ['vista', 'favorito'])->get();
        $generosSeries = $seriesUsuario
            ->load('generos')
            ->pluck('generos')
            ->flatten()
            ->pluck('id')
            ->countBy()
            ->sortDesc()
            ->keys();

        $seriesRecomendadas = Serie::whereHas('generos', function ($q) use ($generosSeries) {
                $q->whereIn('generos.id', $generosSeries);
            })
            ->whereNotIn('id', $seriesUsuario->pluck('id'))
            ->inRandomOrder()
            ->take(16)
            ->get();

        //Videojuegos
        $videojuegosUsuario = $user->videojuegos()->whereIn('videojuego_user.estado', ['jugado', 'favorito'])->get();
        //Sacar géneros desde JSON
        $generosVideojuegos = $videojuegosUsuario
            ->pluck('generos')
            ->flatten()
            ->countBy()
            ->sortDesc()
            ->keys();
        // Recomendación
        // Sin historial no hay géneros que comparar (sin este control saldrían juegos al azar)
        $videojuegosRecomendados = $generosVideojuegos->isEmpty()
            ? collect()
            : Videojuego::where(function ($q) use ($generosVideojuegos) {
                    foreach ($generosVideojuegos as $genero) {
                        $q->orWhereJsonContains('generos', $genero);
                    }
                })
                ->whereNotIn('id', $videojuegosUsuario->pluck('id'))
                ->inRandomOrder()
                ->take(16)
                ->get();

        return view('recomendaciones.index', compact('recomendadas', 'seriesRecomendadas','videojuegosRecomendados'));
    }

    /** Función para eliminar la cuenta del usuario si el quiere*/
    public function eliminarCuenta(Request $request)
    {
        $usuario = Auth::user();

        // borrar foto si existe
        if ($usuario->foto && Storage::disk('public')->exists($usuario->foto)) {
            Storage::disk('public')->delete($usuario->foto);
        }

        // Primero se cierra la sesión y después se borra: Auth::logout() vuelve a guardar al usuario
        // (renueva el remember_token) y, si ya estuviera borrado, lo volvería a crear.
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $usuario->delete();

        return redirect()->route('login')
            ->with('success', 'Cuenta eliminada correctamente');
    }
}