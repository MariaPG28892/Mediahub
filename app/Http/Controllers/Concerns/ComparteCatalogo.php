<?php

namespace App\Http\Controllers\Concerns;

use App\Models\ContenidoControl;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

/**
 * Lo que comparten los catálogos: listas del usuario y paginación de los resultados de TMDB.
 */
trait ComparteCatalogo
{
    /** Orden pedido en la URL (?orden=): popularidad (por defecto), nota, fecha o siempre (solo videojuegos). */
    protected function ordenSolicitado(Request $request): string
    {
        $orden = $request->query('orden');

        return in_array($orden, ['nota', 'fecha', 'siempre'], true) ? $orden : 'popularidad';
    }

    /** Listas personalizadas del usuario para un tipo, con el número de elementos de cada una. */
    protected function listasDelUsuario(string $tipo, string $relacion)
    {
        return Auth::user()?->listas()->where('tipo', $tipo)->withCount($relacion)->get() ?? collect();
    }

    /**
     * Catálogo de TMDB con 18 por página (TMDB devuelve 20): se piden las páginas necesarias,
     * se quitan los ocultos y se pagina a mano para no tener páginas vacías.
     *
     * @param callable $obtenerPagina recibe el número de página de TMDB y devuelve su respuesta
     */
    protected function paginarCatalogoTmdb(Request $request, string $tipo, callable $obtenerPagina, ?string $path = null): LengthAwarePaginator
    {
        $page = $request->query('page', 1);
        $porPagina = 18;
        $tmdbPorPagina = 20;
        $paginasTmdb = ceil($page * $porPagina / $tmdbPorPagina);

        $ocultas = ContenidoControl::where('tipo', $tipo)->where('visible', false)->pluck('api_id')->toArray();

        $todos = collect();
        for ($i = 1; $i <= $paginasTmdb; $i++) {
            $todos = $todos->merge($obtenerPagina($i)['results'] ?? []);
        }

        $todos = $todos->reject(fn ($item) => in_array($item['id'], $ocultas));

        return new LengthAwarePaginator(
            $todos->forPage($page, $porPagina),
            $todos->count(),
            $porPagina,
            $page,
            ['path' => $path ?? $request->url(), 'query' => $request->query()]
        );
    }

    /** Resultados de una búsqueda en TMDB (ya paginada por la API), sin los ocultos. */
    protected function paginarBusquedaTmdb(Request $request, string $tipo, array $data): LengthAwarePaginator
    {
        $page = $request->query('page', 1);
        $porPagina = 18;

        $ocultas = ContenidoControl::where('tipo', $tipo)->where('visible', false)->pluck('api_id')->toArray();

        $resultados = collect($data['results'] ?? [])->reject(fn ($item) => in_array($item['id'], $ocultas));

        return new LengthAwarePaginator(
            $resultados->forPage(1, $porPagina),
            $data['total_results'] ?? $resultados->count(),
            $porPagina,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }
}
