<?php

namespace App\Services;

use App\Models\EpisodioVisto;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Logros del perfil y meta anual de películas. Todo se calcula con lo que el usuario ya tiene guardado.
 * "Vistas" incluye las favoritas (y "jugados" las favoritas de videojuegos), igual que en las estadísticas.
 */
class LogrosUsuario
{
    /** Películas vistas en el año (por la fecha del último cambio de estado). */
    public function peliculasDelAnio(User $usuario, ?int $anio = null): int
    {
        $anio ??= now()->year;

        return DB::table('pelicula_user')->where('user_id', $usuario->id)
            ->whereIn('estado', ['vista', 'favorito'])
            ->whereBetween('updated_at', [Carbon::create($anio)->startOfYear(), Carbon::create($anio)->endOfYear()])
            ->count();
    }

    /** Estado de la meta anual: null si el usuario no se ha puesto ninguna. */
    public function meta(User $usuario): ?array
    {
        if (!$usuario->meta_peliculas) {
            return null;
        }

        $vistas = $this->peliculasDelAnio($usuario);
        $meta = (int) $usuario->meta_peliculas;
        $hoy = now();
        // Ritmo necesario: cuántas deberías llevar hoy para llegar a la meta a final de año
        $esperadas = (int) floor($meta * $hoy->dayOfYear / ($hoy->isLeapYear() ? 366 : 365));

        return [
            'anio' => $hoy->year,
            'meta' => $meta,
            'vistas' => $vistas,
            'porcentaje' => min(100, (int) round($vistas / $meta * 100)),
            'cumplida' => $vistas >= $meta,
            'restantes' => max(0, $meta - $vistas),
            'ritmo' => $vistas >= $meta ? 'cumplida' : ($vistas >= $esperadas ? 'al_dia' : 'atrasado'),
            'diferencia' => abs($vistas - $esperadas),
        ];
    }

    /**
     * Lista de logros con su progreso. Cada uno: clave, icono, titulo, descripcion, actual, objetivo, conseguido.
     */
    public function logros(User $usuario): array
    {
        $contar = fn (string $tabla, array $estados) => DB::table($tabla)->where('user_id', $usuario->id)->whereIn('estado', $estados)->count();

        $peliculas = $contar('pelicula_user', ['vista', 'favorito']);
        $series = $contar('serie_user', ['vista', 'favorito']);
        $juegos = $contar('videojuego_user', ['jugado', 'favorito']);
        $favoritos = $contar('pelicula_user', ['favorito']) + $contar('serie_user', ['favorito']) + $contar('videojuego_user', ['favorito']);
        $total = DB::table('pelicula_user')->where('user_id', $usuario->id)->count()
            + DB::table('serie_user')->where('user_id', $usuario->id)->count()
            + DB::table('videojuego_user')->where('user_id', $usuario->id)->count();
        $puntuados = DB::table('pelicula_user')->where('user_id', $usuario->id)->whereNotNull('puntuacion')->count()
            + DB::table('serie_user')->where('user_id', $usuario->id)->whereNotNull('puntuacion')->count()
            + DB::table('videojuego_user')->where('user_id', $usuario->id)->whereNotNull('puntuacion')->count();
        $resenas = $usuario->resenas()->count() + $usuario->resenasSeries()->count() + $usuario->resenasVideojuegos()->count();
        $episodios = EpisodioVisto::where('user_id', $usuario->id)->count();
        $listas = $usuario->listas()->count();
        $generos = $usuario->peliculas()->wherePivotIn('estado', ['vista', 'favorito'])->with('generos')->get()
            ->pluck('generos')->flatten()->pluck('id')->unique()->count();
        $meta = $this->meta($usuario);

        $pendientes = $contar('pelicula_user', ['pendiente']) + $contar('serie_user', ['pendiente']) + $contar('videojuego_user', ['pendiente']);
        $conNota = fn (int $nota) => DB::table('pelicula_user')->where('user_id', $usuario->id)->where('puntuacion', $nota)->count()
            + DB::table('serie_user')->where('user_id', $usuario->id)->where('puntuacion', $nota)->count()
            + DB::table('videojuego_user')->where('user_id', $usuario->id)->where('puntuacion', $nota)->count();
        $tiposUsados = (int) (DB::table('pelicula_user')->where('user_id', $usuario->id)->exists())
            + (int) (DB::table('serie_user')->where('user_id', $usuario->id)->exists())
            + (int) (DB::table('videojuego_user')->where('user_id', $usuario->id)->exists());
        $dias = $usuario->created_at ? (int) $usuario->created_at->diffInDays(now()) : 0;

        // clave, icono, título, descripción, valor actual, objetivo
        $definiciones = [
            // empezar
            ['primero', '🎬', 'Primer paso', 'Añade tu primer título', $total, 1],
            ['multi', '🎭', 'Multiformato', 'Ten algo guardado en películas, series y videojuegos', $tiposUsados, 3],
            ['foto', '📸', 'Con cara y ojos', 'Sube tu foto de perfil', $usuario->foto ? 1 : 0, 1],
            ['frase', '💬', 'Algo que decir', 'Escribe una frase en tu perfil', $usuario->frase ? 1 : 0, 1],
            ['bio', '📖', 'Mi historia', 'Escribe tu biografía', $usuario->biografia ? 1 : 0, 1],
            // películas
            ['cine10', '🍿', 'Cinéfilo', 'Ve 10 películas', $peliculas, 10],
            ['cine25', '🎟️', 'Habitual de la sala', 'Ve 25 películas', $peliculas, 25],
            ['cine50', '🏆', 'Maratón de cine', 'Ve 50 películas', $peliculas, 50],
            ['cine100', '👑', 'Leyenda del cine', 'Ve 100 películas', $peliculas, 100],
            ['generos5', '🧭', 'Explorador', 'Ve películas de 5 géneros distintos', $generos, 5],
            ['generos10', '🌍', 'Sin fronteras', 'Ve películas de 10 géneros distintos', $generos, 10],
            // series
            ['series1', '📼', 'Hasta el final', 'Termina tu primera serie', $series, 1],
            ['series5', '📺', 'Seriéfilo', 'Termina 5 series', $series, 5],
            ['series15', '🛋️', 'Sofá y manta', 'Termina 15 series', $series, 15],
            ['episodios25', '▶️', 'Un capítulo más', 'Marca 25 episodios', $episodios, 25],
            ['episodios100', '⏱️', 'Maratonista', 'Marca 100 episodios', $episodios, 100],
            ['episodios500', '🚀', 'Sin descanso', 'Marca 500 episodios', $episodios, 500],
            // videojuegos
            ['juegos1', '🕹️', 'Press Start', 'Juega tu primer videojuego', $juegos, 1],
            ['juegos5', '🎮', 'Jugón', 'Juega 5 videojuegos', $juegos, 5],
            ['juegos15', '🧩', 'Jugador empedernido', 'Juega 15 videojuegos', $juegos, 15],
            // opinión
            ['resena1', '✍️', 'Crítico', 'Escribe tu primera reseña', $resenas, 1],
            ['resena5', '🗣️', 'Voz propia', 'Escribe 5 reseñas', $resenas, 5],
            ['resena10', '📝', 'Crítico veterano', 'Escribe 10 reseñas', $resenas, 10],
            ['resena25', '📣', 'Referente', 'Escribe 25 reseñas', $resenas, 25],
            ['notas10', '⭐', 'Con criterio', 'Puntúa 10 títulos', $puntuados, 10],
            ['notas30', '🌟', 'Crítico exigente', 'Puntúa 30 títulos', $puntuados, 30],
            ['nota5', '💎', 'Obra maestra', 'Da un 5 a un título', $conNota(5), 1],
            ['nota1', '💣', 'Sin piedad', 'Da un 1 a un título', $conNota(1), 1],
            // colección
            ['favoritos5', '💜', 'Coleccionista', 'Marca 5 favoritos', $favoritos, 5],
            ['favoritos15', '💖', 'Corazón fiel', 'Marca 15 favoritos', $favoritos, 15],
            ['pendientes10', '📌', 'Lista de espera', 'Guarda 10 títulos como pendientes', $pendientes, 10],
            ['pendientes30', '📚', 'Pila infinita', 'Guarda 30 títulos como pendientes', $pendientes, 30],
            ['lista1', '🗂️', 'Organizado', 'Crea tu primera lista', $listas, 1],
            ['lista3', '🗃️', 'Curador', 'Crea 3 listas', $listas, 3],
            // constancia
            ['conmeta', '🎯', 'Con objetivo', 'Ponte una meta anual de películas', $meta ? 1 : 0, 1],
            ['meta', '🥇', 'Meta cumplida', 'Cumple tu meta anual de películas', $meta && $meta['cumplida'] ? 1 : 0, 1],
            ['dias30', '📅', 'De la casa', 'Lleva un mes en MediaHub', $dias, 30],
            ['dias365', '🎂', 'Aniversario', 'Lleva un año en MediaHub', $dias, 365],
        ];

        return array_map(fn ($d) => [
            'clave' => $d[0], 'icono' => $d[1], 'titulo' => $d[2], 'descripcion' => $d[3],
            'actual' => min($d[4], $d[5]), 'objetivo' => $d[5], 'conseguido' => $d[4] >= $d[5],
        ], $definiciones);
    }
}
