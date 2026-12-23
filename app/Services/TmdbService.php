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
    // Detalle con los vídeos incluidos (tráiler) en la misma petición, en español, inglés o sin idioma
    private const CON_VIDEOS = ['append_to_response' => 'videos,watch/providers,recommendations', 'include_video_language' => 'es,en,null'];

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
        // Textos (títulos, sinopsis) en español; forma parte de la clave de caché
        $params = ['language' => 'es-ES'] + $params;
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

    /**
     * Parámetros de ordenación para /discover. $orden: popularidad (por defecto), nota o fecha.
     * Para nota y fecha se exige un mínimo de votos, para que no ganen títulos con un solo voto,
     * y en fecha se excluyen los estrenos futuros. $campoFecha: primary_release_date o first_air_date.
     */
    private function parametrosOrden(string $orden, string $campoFecha): array
    {
        return match ($orden) {
            'nota' => ['sort_by' => 'vote_average.desc', 'vote_count.gte' => 300],
            'fecha' => [
                'sort_by' => "{$campoFecha}.desc",
                "{$campoFecha}.lte" => now()->toDateString(),
                'vote_count.gte' => 20,
            ],
            default => ['sort_by' => 'popularity.desc'],
        };
    }

    //Función para traer las películas más populares (o por nota / fecha)
    public function getPeliculasPopulares($page = 1, string $orden = 'popularidad')
    {
        return $this->filtrarPeliculas($this->get('/discover/movie', array_merge([
            'include_adult' => false,
            'vote_count.gte' => 100,
            'page' => $page,
        ], $this->parametrosOrden($orden, 'primary_release_date'))));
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
    public function getPeliculasPorGenero($generoId, $page = 1, string $orden = 'popularidad')
    {
        return $this->filtrarPeliculas($this->get('/discover/movie', array_merge([
            'with_genres' => $generoId,
            'page' => $page,
            'include_adult' => false,
        ], $this->parametrosOrden($orden, 'primary_release_date'))));
    }

    /**
     * Películas que se estrenan en los próximos meses (fecha de estreno original), las más esperadas primero.
     */
    public function getPeliculasProximas($page = 1, int $meses = 6): array
    {
        return $this->filtrarPeliculas($this->get('/discover/movie', [
            'include_adult' => false,
            'sort_by' => 'popularity.desc',
            'primary_release_date.gte' => now()->toDateString(),
            'primary_release_date.lte' => now()->addMonths($meses)->toDateString(),
            'page' => $page,
        ]));
    }

    // Series que empiezan a emitirse en los próximos meses
    public function getSeriesProximas($page = 1, int $meses = 6): array
    {
        return $this->get('/discover/tv', [
            'sort_by' => 'popularity.desc',
            'first_air_date.gte' => now()->toDateString(),
            'first_air_date.lte' => now()->addMonths($meses)->toDateString(),
            'page' => $page,
        ]);
    }

    // Series populares
    public function getSeriesPopulares($page = 1, string $orden = 'popularidad')
    {
        if ($orden === 'popularidad') {
            return $this->get('/tv/popular', ['page' => $page]);
        }

        return $this->get('/discover/tv', array_merge(
            ['page' => $page],
            $this->parametrosOrden($orden, 'first_air_date')
        ));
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
    public function getSeriesPorGenero($generoId, $page = 1, string $orden = 'popularidad')
    {
        return $this->get('/discover/tv', array_merge([
            'with_genres' => $generoId,
            'page' => $page,
        ], $this->parametrosOrden($orden, 'first_air_date')));
    }

    // Clave de YouTube del mejor tráiler que venga en el detalle (en español si hay, si no en inglés)
    public function claveTrailer(array $detalle): ?string
    {
        $videos = collect($detalle['videos']['results'] ?? [])
            ->filter(fn ($v) => ($v['site'] ?? '') === 'YouTube' && !empty($v['key']))
            // tráiler antes que otros vídeos, y en español antes que en otros idiomas
            ->sortByDesc(fn ($v) => (($v['type'] ?? '') === 'Trailer' ? 2 : 0) + (($v['iso_639_1'] ?? '') === 'es' ? 1 : 0));

        return $videos->first()['key'] ?? null;
    }

    /**
     * Dónde ver un título en España (datos de JustWatch que da TMDB), a partir del detalle ya pedido.
     * Devuelve null si no hay ninguna plataforma.
     */
    public function proveedores(array $detalle, string $pais = 'ES'): ?array
    {
        $region = $detalle['watch/providers']['results'][$pais] ?? null;
        if (!is_array($region)) {
            return null;
        }

        $limpiar = fn (string $clave) => collect($region[$clave] ?? [])
            ->filter(fn ($p) => !empty($p['provider_name']) && !empty($p['logo_path']))
            ->sortBy('display_priority')
            ->map(fn ($p) => ['nombre' => $p['provider_name'], 'logo' => $p['logo_path']])
            ->values()
            ->all();

        $grupos = ['incluido' => $limpiar('flatrate'), 'alquiler' => $limpiar('rent'), 'compra' => $limpiar('buy')];
        if (!array_filter($grupos)) {
            return null;
        }

        return $grupos + ['enlace' => $region['link'] ?? null];
    }

    /**
     * Títulos recomendados a partir del detalle ya pedido: solo con póster y sin contenido adulto.
     * $ocultos son los ids que el gestor ha ocultado.
     */
    public function recomendadas(array $detalle, array $ocultos = [], int $max = 12): array
    {
        $resultados = $this->filtrarPeliculas($detalle['recommendations'] ?? []);

        return collect($resultados['results'] ?? [])
            ->filter(fn ($r) => !empty($r['poster_path']) && !in_array($r['id'] ?? null, $ocultos))
            ->take($max)
            ->values()
            ->all();
    }

    // Detalles de una película
    public function getPelicula($id): array
    {
        return $this->get("/movie/{$id}", self::CON_VIDEOS, self::TTL_DETALLES);
    }

    // Reparto de una película
    public function getCreditosPelicula($id): array
    {
        return $this->get("/movie/{$id}/credits", [], self::TTL_DETALLES);
    }

    // Detalles de una serie
    public function getSerie($id): array
    {
        return $this->get("/tv/{$id}", self::CON_VIDEOS, self::TTL_DETALLES);
    }

    // Reparto de una serie
    public function getCreditosSerie($id): array
    {
        return $this->get("/tv/{$id}/credits", [], self::TTL_DETALLES);
    }
}
