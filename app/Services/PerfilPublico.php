<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Datos que ven los demás usuarios en el perfil público de alguien: favoritos, reseñas publicadas y logros.
 * Nunca incluye datos privados (email, teléfono, fecha de nacimiento) ni reseñas pendientes.
 */
class PerfilPublico
{
    public function __construct(private LogrosUsuario $logros, private EstadisticasUsuario $estadisticas)
    {
    }

    public function datos(User $usuario): array
    {
        $logros = collect($this->logros->logros($usuario));

        return [
            'favoritos' => $this->favoritos($usuario),
            'resenas' => $this->resenas($usuario),
            'logrosConseguidos' => $logros->where('conseguido', true)->values(),
            'logrosTotal' => $logros->count(),
            'generoFavorito' => $this->estadisticas->generoFavorito($usuario),
            'totales' => [
                'peliculas' => $usuario->peliculas()->count(),
                'series' => $usuario->series()->count(),
                'videojuegos' => $usuario->videojuegos()->count(),
            ],
        ];
    }

    /** Listas que el usuario ha marcado como públicas, con hasta 8 títulos de cada una. */
    public function listasPublicas(User $usuario): Collection
    {
        $tipos = [
            'pelicula' => ['Película', 'peliculas', fn ($m) => ['titulo' => $m->titulo, 'poster' => $m->poster_url, 'url' => route('ver_detalle_pelicula', $m->tmdb_id)]],
            'serie' => ['Serie', 'series', fn ($m) => ['titulo' => $m->titulo, 'poster' => $m->poster ? 'https://image.tmdb.org/t/p/w500' . $m->poster : asset('images/no-poster.png'), 'url' => route('ver_detalle_serie', $m->tmdb_id)]],
            'videojuego' => ['Videojuego', 'videojuegos', fn ($m) => ['titulo' => $m->nombre, 'poster' => $m->poster ?: asset('images/no-poster.png'), 'url' => route('ver_detalle_videojuego', $m->rawg_id)]],
        ];

        return $usuario->listas()->where('publica', true)->orderBy('nombre')->get()->map(function ($lista) use ($tipos) {
            [$etiqueta, $relacion, $mapa] = $tipos[$lista->tipo] ?? $tipos['pelicula'];

            return [
                'nombre' => $lista->nombre,
                'tipo' => $etiqueta,
                'total' => $lista->$relacion()->count(),
                'items' => $lista->$relacion()->limit(8)->get()->map($mapa),
            ];
        });
    }

    /** Hasta 6 favoritos de cada tipo, los últimos tocados primero. */
    private function favoritos(User $usuario): array
    {
        $tira = fn ($relacion, \Closure $datos, string $ruta, string $campoId) => $relacion
            ->wherePivot('estado', 'favorito')->orderByPivot('updated_at', 'desc')->limit(6)->get()
            ->map(fn ($m) => $datos($m) + ['url' => route($ruta, $m->{$campoId})]);

        return [
            ['titulo' => 'Películas favoritas', 'items' => $tira($usuario->peliculas(), fn ($p) => ['titulo' => $p->titulo, 'poster' => $p->poster_url], 'ver_detalle_pelicula', 'tmdb_id')],
            ['titulo' => 'Series favoritas', 'items' => $tira($usuario->series(), fn ($s) => ['titulo' => $s->titulo, 'poster' => $s->poster ? 'https://image.tmdb.org/t/p/w500' . $s->poster : asset('images/no-poster.png')], 'ver_detalle_serie', 'tmdb_id')],
            ['titulo' => 'Videojuegos favoritos', 'items' => $tira($usuario->videojuegos(), fn ($j) => ['titulo' => $j->nombre, 'poster' => $j->poster ?: asset('images/no-poster.png')], 'ver_detalle_videojuego', 'rawg_id')],
        ];
    }

    /** Las 5 reseñas publicadas (aprobadas) más recientes de los tres tipos. */
    private function resenas(User $usuario): Collection
    {
        $fuentes = [
            ['Película', 'fas fa-film', $usuario->resenas(), 'pelicula', 'titulo', 'ver_detalle_pelicula', 'tmdb_id'],
            ['Serie', 'fas fa-video', $usuario->resenasSeries(), 'serie', 'titulo', 'ver_detalle_serie', 'tmdb_id'],
            ['Videojuego', 'fas fa-gamepad', $usuario->resenasVideojuegos(), 'videojuego', 'nombre', 'ver_detalle_videojuego', 'rawg_id'],
        ];

        $todas = collect();
        foreach ($fuentes as [$tipo, $icono, $consulta, $relacion, $campo, $ruta, $campoId]) {
            foreach ($consulta->where('aprobada', true)->with($relacion)->latest()->limit(5)->get() as $r) {
                $contenido = $r->$relacion;
                $todas->push([
                    'tipo' => $tipo, 'icono' => $icono, 'titulo' => $contenido?->$campo ?? $tipo,
                    'url' => $contenido ? route($ruta, $contenido->$campoId) : null,
                    'texto' => $r->contenido, 'spoiler' => (bool) $r->spoiler, 'fecha' => $r->created_at,
                ]);
            }
        }

        return $todas->sortByDesc('fecha')->take(5)->values();
    }
}
