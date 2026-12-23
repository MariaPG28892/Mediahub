<?php

namespace App\Services;

use App\Models\Genero;
use App\Models\Pelicula;
use App\Models\Serie;
use App\Models\Videojuego;
use Illuminate\Support\Carbon;

/**
 * Guarda en nuestra base de datos el contenido que viene de TMDB y RAWG.
 * Solo se usa cuando el usuario cambia el estado, puntúa o hace una reseña,
 * para no depender al 100% de las APIs ni llenar la base de datos de datos sin uso.
 *
 * Si la API falla, aborta con 503 y no guarda nada, para no sobreescribir datos buenos con campos vacíos.
 */
class CatalogoSync
{
    public function __construct(
        private TmdbService $tmdb,
        private RawgService $rawg,
    ) {}

    public function pelicula($tmdbId): Pelicula
    {
        $data = $this->tmdb->getPelicula($tmdbId);
        abort_if(empty($data), 503, 'No se pudo obtener la película, inténtalo de nuevo.');

        $pelicula = Pelicula::updateOrCreate(
            ['tmdb_id' => $tmdbId],
            [
                'titulo' => $data['title'] ?? '',
                'descripcion' => $data['overview'] ?? '',
                'poster' => $data['poster_path'] ?? null,
                'backdrop' => $data['backdrop_path'] ?? null,
                'fecha_estreno' => $this->fecha($data['release_date'] ?? null),
                'rating' => $data['vote_average'] ?? null,
            ]
        );

        // Añade géneros nuevos sin eliminar los anteriores
        $pelicula->generos()->syncWithoutDetaching($this->idsGeneros($data['genres'] ?? []));

        return $pelicula;
    }

    public function serie($tmdbId): Serie
    {
        $data = $this->tmdb->getSerie($tmdbId);
        abort_if(empty($data), 503, 'No se pudo obtener la serie, inténtalo de nuevo.');

        $serie = Serie::updateOrCreate(
            ['tmdb_id' => $tmdbId],
            [
                'titulo' => $data['name'] ?? '',
                'descripcion' => $data['overview'] ?? '',
                'poster' => $data['poster_path'] ?? null,
                'backdrop' => $data['backdrop_path'] ?? null,
                'fecha_estreno' => $this->fecha($data['first_air_date'] ?? null),
                'emision' => $data['status'] ?? null,
                'numero_temporadas' => $data['number_of_seasons'] ?? null,
                'numero_episodios' => $data['number_of_episodes'] ?? null,
                'rating' => $data['vote_average'] ?? null,
            ]
        );

        // En las series los géneros se reemplazan (solo si la API los trae)
        $ids = $this->idsGeneros($data['genres'] ?? []);
        if (!empty($ids)) {
            $serie->generos()->sync($ids);
        }

        return $serie;
    }

    public function videojuego($rawgId): Videojuego
    {
        $data = $this->rawg->getJuego($rawgId);
        abort_if(empty($data), 503, 'No se pudo obtener el videojuego, inténtalo de nuevo.');

        return Videojuego::updateOrCreate(
            ['rawg_id' => $rawgId],
            [
                'nombre' => $data['name'] ?? '',
                'descripcion' => $data['description_raw'] ?? null,
                'poster' => $data['background_image'] ?? $data['background_image_additional'] ?? null,
                'rating' => $data['rating'] ?? null,
                'fecha_lanzamiento' => $this->fecha($data['released'] ?? null),
                'generos' => $this->nombres($data['genres'] ?? []),
                'plataformas' => collect($data['platforms'] ?? [])
                    ->map(fn ($p) => $p['platform']['name'] ?? null)
                    ->filter()
                    ->values(),
                'desarrolladores' => $this->nombres($data['developers'] ?? []),
                'editores' => $this->nombres($data['publishers'] ?? []),
                'tags' => $this->nombres($data['tags'] ?? []),
                'estado' => 'lanzado',
            ]
        );
    }

    private function fecha(?string $fecha): ?string
    {
        return empty($fecha) ? null : Carbon::parse($fecha)->format('Y-m-d');
    }

    private function nombres(array $items)
    {
        return collect($items)->pluck('name')->values();
    }

    /** @return int[] */
    private function idsGeneros(array $generos): array
    {
        return collect($generos)
            ->map(fn ($g) => Genero::firstOrCreate(['nombre' => $g['name']])->id)
            ->all();
    }
}
