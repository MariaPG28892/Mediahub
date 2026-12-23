<?php

namespace App\Http\Controllers;

use App\Models\Pelicula;
use App\Services\ActividadUsuario;
use App\Services\EstadisticasUsuario;
use App\Models\Serie;
use App\Models\Videojuego;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class PerfilController extends Controller
{
    /**
     * Función para el listado del perfil tanto películas, series o videojuegos, como las reseñas y las listas.
     */
    public function index(ActividadUsuario $actividad)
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

        return view('perfil.index', ['usuario' => $usuario, 'colecciones' => $colecciones, 'resumenResenas' => $resumenResenas, 'seguirViendo' => $actividad->seguirViendo($usuario), 'actividadReciente' => $actividad->reciente($usuario)]);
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
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->only(['name','email','fecha_nacimiento','telefono','biografia']);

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