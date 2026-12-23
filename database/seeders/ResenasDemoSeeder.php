<?php

namespace Database\Seeders;

use App\Models\Pelicula;
use App\Models\ResenaPelicula;
use App\Models\ResenaSerie;
use App\Models\ResenaVideojuego;
use App\Models\Serie;
use App\Models\User;
use App\Models\Videojuego;
use App\Models\VotoResena;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Reseñas de ejemplo para ver las fichas con contenido (orden, "ver más", útil, spoilers, pendientes).
 * Solo para desarrollo:  php artisan db:seed --class=ResenasDemoSeeder
 * Se puede repetir sin duplicar. Los usuarios de ejemplo son demo1@demo.test ... demo8@demo.test (contraseña demo1234).
 * Para quitarlos:  User::where('email', 'like', '%@demo.test')->delete()  (sus reseñas y votos se borran con ellos).
 */
class ResenasDemoSeeder extends Seeder
{
    private const TEXTOS = [
        'Un clásico absoluto, de lo mejor que he visto en años.',
        'El giro final sigue funcionando por mucho que lo conozcas.',
        'Muy sobrevalorado para mí, aunque entretiene.',
        'La banda sonora y la ambientación son espectaculares.',
        'Interpretaciones enormes. Lo he recomendado a todo el mundo.',
        "Me ha dejado pensando varios días.\nDe esas que apetece volver a ver.",
        'Divertido y oscuro a partes iguales.',
        'Empieza lento, pero el último tramo lo compensa todo.',
    ];

    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            $this->command?->error('Este seeder solo se ejecuta en entorno local.');

            return;
        }

        $usuarios = collect(range(1, 8))->map(fn ($i) => User::firstOrCreate(
            ['email' => "demo$i@demo.test"],
            ['name' => "Usuario Demo $i", 'nombre_usuario' => "demo_$i", 'password' => Hash::make('demo1234')]
        ));

        $peliculas = [550 => 'El club de la lucha', 1003596 => 'Vengadores: Doomsday', 24428 => 'Los Vengadores', 1170608 => 'Dune: Parte tres'];
        $serie = Serie::firstOrCreate(['tmdb_id' => 1396], ['titulo' => 'Breaking Bad']);
        $juego = Videojuego::firstOrCreate(['rawg_id' => 3498], ['nombre' => 'Grand Theft Auto V']);

        foreach ($peliculas as $tmdbId => $titulo) {
            $peli = Pelicula::firstOrCreate(['tmdb_id' => $tmdbId], ['titulo' => $titulo]);
            $this->sembrar(ResenaPelicula::class, 'pelicula_id', $peli->id, 'pelicula', $peli->usuarios(), 'vista', $usuarios);
        }
        $this->sembrar(ResenaSerie::class, 'serie_id', $serie->id, 'serie', $serie->usuarios(), 'vista', $usuarios);
        $this->sembrar(ResenaVideojuego::class, 'videojuego_id', $juego->id, 'videojuego', $juego->users(), 'jugado', $usuarios);

        $this->command?->info('Reseñas de ejemplo creadas: 8 por título (4 películas, una serie y un juego) (una pendiente y una con spoiler), con notas y votos "útil".');
    }

    private function sembrar(string $modelo, string $campo, int $id, string $tipo, $relacion, string $estado, $usuarios): void
    {
        foreach ($usuarios as $i => $usuario) {
            $resena = $modelo::firstOrCreate(
                ['user_id' => $usuario->id, $campo => $id],
                [
                    'contenido' => self::TEXTOS[$i],
                    'aprobada' => $i !== 7,   // la última queda pendiente: la verá el gestor
                    'spoiler' => $i === 1,    // la segunda lleva aviso de spoiler
                ]
            );
            $resena->forceFill(['created_at' => now()->subDays(12 - $i)])->save();

            $relacion->syncWithoutDetaching([$usuario->id => ['estado' => $estado, 'puntuacion' => ($i % 5) + 1]]);

            // votos "útil" de los demás: las primeras reciben más
            if ($resena->aprobada) {
                foreach ($usuarios->where('id', '!=', $usuario->id)->take(max(0, 5 - $i)) as $votante) {
                    VotoResena::firstOrCreate(['user_id' => $votante->id, 'tipo' => $tipo, 'resena_id' => $resena->id]);
                }
            }
        }
    }
}
