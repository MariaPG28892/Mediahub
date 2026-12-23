<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RawgService
{
    private string $baseUrl;
    private string $key;

    // Tiempos de caché (en segundos)
    private const TTL_LISTADOS = 3600;   // 1 h
    private const TTL_FIJOS = 86400;     // 24 h: géneros, plataformas y detalles

    public function __construct()
    {
        $this->baseUrl = (string) config('services.rawg.base_url');
        $this->key = (string) config('services.rawg.key');
    }

    // Deja un aviso para el usuario en la página que se está mostrando (lo pinta layouts/mensajes)
    private function avisarFallo(): void
    {
        rescue(fn () => session()->now('error', 'No se pudo conectar con RAWG. Es posible que falte contenido; inténtalo de nuevo en unos minutos.'), report: false);
    }

    /**
     * Petición GET a RAWG con caché, timeout y reintento.
     * Solo se guardan en caché las respuestas correctas: si la API falla devuelve [] y no se cachea,
     * así un error puntual no se queda guardado durante horas.
     */
    private function get(string $ruta, array $params, int $ttl, int $timeout = 20): array
    {
        ksort($params);
        $clave = 'rawg_' . md5($ruta . json_encode($params));

        $cacheado = Cache::get($clave);
        if ($cacheado !== null) {
            return $cacheado;
        }

        try {
            $response = Http::timeout($timeout)
                ->retry(2, 200, throw: false)
                ->get($this->baseUrl . $ruta, ['key' => $this->key] + $params);
        } catch (ConnectionException $e) {
            Log::warning("RAWG sin conexión en {$ruta}: " . $e->getMessage());
            $this->avisarFallo();
            return [];
        }

        if ($response->failed()) {
            Log::warning("RAWG respondió {$response->status()} en {$ruta}");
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

    /**
     * Parámetros de ordenación para /games. $orden: popularidad (por defecto), nota, fecha o siempre.
     * RAWG no trae un "populares ahora", así que se limita por fechas:
     * - popularidad: los más añadidos por los usuarios en los últimos 12 meses (sin límite salen siempre los clásicos).
     * - nota: mejor puntuados con Metacritic de 70 o más (sin ese filtro ganan juegos con 10 votos).
     * - siempre: los más añadidos de toda la historia (los clásicos).
     * - fecha: los más añadidos de los últimos 3 meses (por fecha pura salen demos sin votos).
     */
    private function parametrosOrden(string $orden): array
    {
        $hoy = now()->toDateString();

        return match ($orden) {
            'nota' => ['ordering' => '-rating', 'metacritic' => '70,100'],
            'siempre' => ['ordering' => '-added'],
            'fecha' => ['ordering' => '-added', 'dates' => now()->subMonths(3)->toDateString() . ',' . $hoy],
            default => ['ordering' => '-added', 'dates' => now()->subYear()->toDateString() . ',' . $hoy],
        };
    }

    //Sacar juegos con buena portada
    public function getJuegosBonitos($page = 1, string $orden = 'popularidad')
    {
        return $this->get('/games', array_merge([
            'page' => $page,
            'page_size' => 20,
        ], $this->parametrosOrden($orden)), self::TTL_LISTADOS);
    }

    // Juegos que salen en los próximos meses, los más esperados primero
    public function getJuegosProximos($page = 1, int $meses = 12): array
    {
        return $this->get('/games', [
            'page' => $page,
            'page_size' => 40,
            'ordering' => '-added',
            'dates' => now()->addDay()->toDateString() . ',' . now()->addMonths($meses)->toDateString(),
        ], self::TTL_LISTADOS);
    }

    //buscar
    public function buscarJuegos($query, $page = 1)
    {
        return $this->get('/games', [
            'search' => $query,
            'search_precise' => 1,
            'page' => $page,
            'page_size' => 20,
        ], self::TTL_LISTADOS, 30);
    }

    //Buscar por genero
    public function getJuegosPorGenero($generoId, $page = 1, string $orden = 'popularidad')
    {
        return $this->get('/games', array_merge([
            'genres' => $generoId,
            'page' => $page,
            'page_size' => 20,
        ], $this->parametrosOrden($orden)), self::TTL_LISTADOS);
    }

    //Sacar los generos
    public function getGeneros()
    {
        return $this->get('/genres', [], self::TTL_FIJOS);
    }

    //Sacar el juego y sus detalles.
    public function getJuego($id)
    {
        return $this->get("/games/{$id}", [], self::TTL_FIJOS);
    }

    //Capturas de pantalla del juego
    public function getCapturas($id): array
    {
        return $this->get("/games/{$id}/screenshots", [], self::TTL_FIJOS)['results'] ?? [];
    }

    //Sacar las plataformas
    public function getPlataformas()
    {
        return $this->get('/platforms', [], self::TTL_FIJOS);
    }
}
