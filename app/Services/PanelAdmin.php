<?php

namespace App\Services;

use App\Models\Pelicula;
use App\Models\ResenaPelicula;
use App\Models\ResenaSerie;
use App\Models\ResenaVideojuego;
use App\Models\Serie;
use App\Models\User;
use App\Models\Videojuego;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Datos del dashboard del panel de administrador.
 */
class PanelAdmin
{
    private const MODELOS_RESENA = [
        'peliculas' => ResenaPelicula::class,
        'series' => ResenaSerie::class,
        'videojuegos' => ResenaVideojuego::class,
    ];

    public function resumen(): array
    {
        $pendientes = [];
        $totalResenas = 0;
        foreach (self::MODELOS_RESENA as $tipo => $modelo) {
            $pendientes[$tipo] = $modelo::where('aprobada', false)->count();
            $totalResenas += $modelo::count();
        }

        return [
            'usuarios' => User::count(),
            'nuevos' => User::where('created_at', '>=', now()->subDays(7))->count(),
            'activos' => User::where('ultimo_login', '>=', now()->subDays(7))->count(),
            'bloqueados' => User::where('bloqueado', true)->count(),
            'pendientes' => array_sum($pendientes),
            'denuncias' => \App\Models\DenunciaResena::pendientes()->count(),
            'pendientesPorTipo' => $pendientes,
            'resenas' => $totalResenas,
            'guardados' => DB::table('pelicula_user')->count() + DB::table('serie_user')->count() + DB::table('videojuego_user')->count(),
        ];
    }

    /**
     * Nuevos usuarios por semana (las últimas $semanas, de la más antigua a la actual).
     */
    public function registrosPorSemana(int $semanas = 8): array
    {
        return $this->porSemana($semanas, fn (Carbon $desde, Carbon $hasta) => User::whereBetween('created_at', [$desde, $hasta])->count());
    }

    /**
     * Reseñas escritas por semana (de los tres tipos).
     */
    public function resenasPorSemana(int $semanas = 8): array
    {
        return $this->porSemana($semanas, function (Carbon $desde, Carbon $hasta) {
            $total = 0;
            foreach (self::MODELOS_RESENA as $modelo) {
                $total += $modelo::whereBetween('created_at', [$desde, $hasta])->count();
            }

            return $total;
        });
    }

    private function porSemana(int $semanas, \Closure $contar): array
    {
        $serie = [];
        for ($i = $semanas - 1; $i >= 0; $i--) {
            $desde = now()->startOfWeek()->subWeeks($i);
            $serie[] = [
                'etiqueta' => $desde->format('d/m'),
                'valor' => $contar($desde, $desde->copy()->endOfWeek()),
            ];
        }
        $maximo = max(1, max(array_column($serie, 'valor')));

        return array_map(fn ($p) => $p + ['alto' => (int) round($p['valor'] / $maximo * 100)], $serie);
    }

    /**
     * Los títulos que más usuarios tienen guardados (películas, series y videojuegos juntos).
     */
    public function masGuardados(int $limite = 5): Collection
    {
        $tipos = [
            ['Película', 'pelicula_user', 'pelicula_id', 'peliculas', 'titulo', 'fas fa-film', fn ($t) => route('ver_detalle_pelicula', $t->tmdb_id), 'tmdb_id'],
            ['Serie', 'serie_user', 'serie_id', 'series', 'titulo', 'fas fa-video', fn ($t) => route('ver_detalle_serie', $t->tmdb_id), 'tmdb_id'],
            ['Videojuego', 'videojuego_user', 'videojuego_id', 'videojuegos', 'nombre', 'fas fa-gamepad', fn ($t) => route('ver_detalle_videojuego', $t->rawg_id), 'rawg_id'],
        ];

        $lista = collect();
        foreach ($tipos as [$nombre, $pivot, $clave, $tabla, $campo, $icono, $url, $campoId]) {
            $filas = DB::table($pivot)->join($tabla, "$tabla.id", '=', "$pivot.$clave")
                ->selectRaw("$tabla.$campo as titulo, $tabla.$campoId as ref, count(*) as n")
                ->groupBy("$tabla.id", "$tabla.$campo", "$tabla.$campoId")
                ->orderByDesc('n')->limit($limite)->get();
            foreach ($filas as $f) {
                $lista->push([
                    'tipo' => $nombre, 'icono' => $icono, 'titulo' => $f->titulo, 'n' => (int) $f->n,
                    'url' => $url((object) [$campoId => $f->ref]),
                ]);
            }
        }

        return $lista->sortByDesc('n')->take($limite)->values();
    }

    /**
     * Reseñas pendientes de moderar, de las más recientes a las más antiguas.
     */
    public function pendientesRecientes(int $limite = 5): Collection
    {
        $lista = collect();
        $relaciones = ['peliculas' => ['pelicula', 'titulo', 'fas fa-film', 'Película'], 'series' => ['serie', 'titulo', 'fas fa-video', 'Serie'], 'videojuegos' => ['videojuego', 'nombre', 'fas fa-gamepad', 'Videojuego']];

        foreach (self::MODELOS_RESENA as $tipo => $modelo) {
            [$relacion, $campo, $icono, $nombre] = $relaciones[$tipo];
            foreach ($modelo::with(['usuario', $relacion])->where('aprobada', false)->latest()->limit($limite)->get() as $r) {
                $lista->push([
                    'tipo' => $tipo, 'tipoNombre' => $nombre, 'icono' => $icono, 'id' => $r->id,
                    'usuario' => $r->usuario?->nombre_usuario ?? 'Usuario eliminado',
                    'titulo' => $r->{$relacion}?->{$campo} ?? $nombre,
                    'texto' => $r->contenido, 'cuando' => $r->created_at, 'spoiler' => (bool) ($r->spoiler ?? false),
                ]);
            }
        }

        return $lista->sortByDesc('cuando')->take($limite)->values();
    }

    public function usuariosRecientes(int $limite = 5): Collection
    {
        return User::latest()->limit($limite)->get();
    }
}
