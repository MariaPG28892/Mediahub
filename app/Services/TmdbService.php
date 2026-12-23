<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TmdbService
{
    private string $baseUrl;
    private string $token;

    // Palabras clave a bloquear en las películas
    private const PALABRAS_BLOQUEADAS = ['sex', 'lust', 'erotic', 'affair', 'voyeur', 'betrayal'];

    // Tiempos de caché (en segundos)
    private const TTL_LISTADOS = 1800;   // 30 min: populares, géneros
    private const TTL_BUSQUEDAS = 600;   // 10 min
    private const TTL_DETALLES = 86400;  // 24 h: detalles y créditos

    //Realizo un constructor que me guarde la URL y el token del archivo .env para poder usarlo más facilmente.
    public function __construct()
    {
        $this->baseUrl = (string) config('services.tmdb.base_url');
        $this->token = (string) config('services.tmdb.token');
    }

    // Deja un aviso para el usuario en la página que se está mostrando (lo pinta layouts/mensajes)
    private function avisarFallo(): void
    {
        rescue(fn () => session()->now('error', 'No se pudo conectar con TMDB. Es posible que falte contenido; inténtalo de nuevo en unos minutos.'), report: false);
    }

    /**
     * Petición GET a TMDB con caché, timeout y reintento.
     * Solo se guardan en caché las respuestas correctas: si la API falla devuelve [] y no se cachea,
     * así un error puntual no se queda guardado durante horas.
     */
    private function get(string $ruta, array $params = [], int $ttl = self::TTL_LISTADOS): array
    {
        ksort($params);
        $clave = 'tmdb_' . md5($ruta . json_encode($params));

        $cacheado = Cache::get($clave);
        if ($cacheado !== null) {
            return $cacheado;
        }

        try {
            $response = Http::withToken($this->token)
                ->timeout(15)
                ->retry(2, 200, throw: false)
                ->get($this->baseUrl . $ruta, $params);
        } catch (ConnectionException $e) {
            Log::warning("TMDB sin conexión en {$ruta}: " . $e->getMessage());
            $this->avisarFallo();
            return [];
        }

        if ($response->failed()) {
            Log::warning("TMDB respondió {$response->status()} en {$ruta}");
            // Un 404 es "no existe", no una caída del servicio: no avisamos de problemas de conexión
            if ($response->status() !== 404) {
                $this->avisarFallo();
            }
            return [];
        }

        $data = $response->json() ?? [];
        Cache::put($clave, $data, $ttl);

        return $data;
    }

    // Quita las películas adultas o con palabras no deseadas en la sinopsis
    private function filtrarPeliculas(array $response): array
    {
        $response['results'] = array_filter($response['results'] ?? [], function ($peli) {
            $texto = strtolower($peli['overview'] ?? '');

            foreach (self::PALABRAS_BLOQUEADAS as $palabra) {
                if (str_contains($texto, $palabra)) {
                    return false;
                }
            }

            return !($peli['adult'] ?? false);
        });

        return $response;
    }

    //Función para traer las películas más populares
    public function getPeliculasPopulares($page = 1)
    {
        return $this->filtrarPeliculas($this->get('/discover/movie', [
            'sort_by' => 'popularity.desc',
            'include_adult' => false,
            'vote_count.gte' => 100,
            'page' => $page,
        ]));
    }

    //Función para buscar las películas desde la API
    public function buscarPeliculas($query, $page = 1)
    {
        return $this->filtrarPeliculas($this->get('/search/movie', [
            'query' => $query,
            'page' => $page,
            'include_adult' => false,
        ], self::TTL_BUSQUEDAS));
    }

    //Filtrar según el género
    public function getPeliculasPorGenero($generoId, $page = 1)
    {
        return $this->filtrarPeliculas($this->get('/discover/movie', [
            'with_genres' => $generoId,
            'page' => $page,
            'sort_by' => 'popularity.desc',
            'include_adult' => false,
        ]));
    }

    // Series populares
    public function getSeriesPopulares($page = 1)
    {
        return $this->get('/tv/popular', ['page' => $page]);
    }

    // Buscar series
    public function buscarSeries($query, $page = 1)
    {
        return $this->get('/search/tv', [
            'query' => $query,
            'page' => $page,
        ], self::TTL_BUSQUEDAS);
    }

    // Series por género
    public function getSeriesPorGenero($generoId, $page = 1)
    {
        return $this->get('/discover/tv', [
            'with_genres' => $generoId,
            'page' => $page,
            'sort_by' => 'popularity.desc',
        ]);
    }

    // Detalles de una película
    public function getPelicula($id): array
    {
        return $this->get("/movie/{$id}", [], self::TTL_DETALLES);
    }

    // Reparto de una película
    public function getCreditosPelicula($id): array
    {
        return $this->get("/movie/{$id}/credits", [], self::TTL_DETALLES);
    }

    // Detalles de una serie
    public function getSerie($id): array
    {
        return $this->get("/tv/{$id}", [], self::TTL_DETALLES);
    }

    // Reparto de una serie
    public function getCreditosSerie($id): array
    {
        return $this->get("/tv/{$id}/credits", [], self::TTL_DETALLES);
    }
}
