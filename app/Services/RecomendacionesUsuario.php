<?php

namespace App\Services;

use App\Models\Pelicula;
use App\Models\Serie;
use App\Models\User;
use App\Models\Videojuego;
use Illuminate\Support\Collection;

/**
 * Recomendaciones a medida: títulos del catálogo local de los géneros que más ve el usuario y que aún no tiene.
 */
class RecomendacionesUsuario
{
    public function peliculas(User $usuario, int $limite = 16): Collection
    {
        $vistas = $usuario->peliculas()->whereIn('pelicula_user.estado', ['vista', 'favorito'])->get();
        $generos = $vistas->load('generos')->pluck('generos')->flatten()->pluck('id')->countBy()->sortDesc()->keys();

        return Pelicula::whereHas('generos', fn ($q) => $q->whereIn('generos.id', $generos))
            ->whereNotIn('id', $vistas->pluck('id'))
            ->inRandomOrder()->take($limite)->get();
    }

    public function series(User $usuario, int $limite = 16): Collection
    {
        $vistas = $usuario->series()->whereIn('serie_user.estado', ['vista', 'favorito'])->get();
        $generos = $vistas->load('generos')->pluck('generos')->flatten()->pluck('id')->countBy()->sortDesc()->keys();

        return Serie::whereHas('generos', fn ($q) => $q->whereIn('generos.id', $generos))
            ->whereNotIn('id', $vistas->pluck('id'))
            ->inRandomOrder()->take($limite)->get();
    }

    public function videojuegos(User $usuario, int $limite = 16): Collection
    {
        $jugados = $usuario->videojuegos()->whereIn('videojuego_user.estado', ['jugado', 'favorito'])->get();
        // Los géneros de los videojuegos están en un JSON
        $generos = $jugados->pluck('generos')->flatten()->countBy()->sortDesc()->keys();

        // Sin historial no hay géneros que comparar (sin este control saldrían juegos al azar)
        if ($generos->isEmpty()) {
            return collect();
        }

        return Videojuego::where(function ($q) use ($generos) {
                foreach ($generos as $genero) {
                    $q->orWhereJsonContains('generos', $genero);
                }
            })
            ->whereNotIn('id', $jugados->pluck('id'))
            ->inRandomOrder()->take($limite)->get();
    }

    /**
     * Mezcla de los tres tipos para el carrusel "Para ti" del perfil (uno de cada, alternando).
     */
    public function paraTi(User $usuario, int $porTipo = 6): Collection
    {
        $grupos = [
            $this->peliculas($usuario, $porTipo)->map(fn ($p) => [
                'tipo' => 'Película', 'titulo' => $p->titulo, 'poster' => $p->poster_url, 'nota' => $p->rating,
                'url' => route('ver_detalle_pelicula', $p->tmdb_id),
            ])->values(),
            $this->series($usuario, $porTipo)->map(fn ($s) => [
                'tipo' => 'Serie', 'titulo' => $s->titulo, 'poster' => $s->poster ? 'https://image.tmdb.org/t/p/w500' . $s->poster : null, 'nota' => $s->rating ?? null,
                'url' => route('ver_detalle_serie', $s->tmdb_id),
            ])->values(),
            $this->videojuegos($usuario, $porTipo)->map(fn ($j) => [
                'tipo' => 'Videojuego', 'titulo' => $j->nombre, 'poster' => $j->poster ?: asset('img/no-image.png'), 'nota' => $j->rating ?? null,
                'url' => route('ver_detalle_videojuego', $j->rawg_id),
            ])->values(),
        ];

        $mezcla = collect();
        for ($i = 0; $i < $porTipo; $i++) {
            foreach ($grupos as $grupo) {
                if (isset($grupo[$i])) {
                    $mezcla->push($grupo[$i]);
                }
            }
        }

        return $mezcla;
    }
}
