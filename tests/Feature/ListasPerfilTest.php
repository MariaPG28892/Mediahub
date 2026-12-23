<?php

namespace Tests\Feature;

use App\Models\Genero;
use App\Models\Lista;
use App\Models\Pelicula;
use App\Models\ResenaPelicula;
use App\Models\Serie;
use App\Models\User;
use App\Models\Videojuego;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Listas personales del usuario (estados y listas propias), perfil, recomendaciones y borrado de cuenta.
 */
class ListasPerfilTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        return User::factory()->create(['role' => 'usuario']);
    }

    private function pelicula(string $titulo, int $tmdb): Pelicula
    {
        return Pelicula::create(['tmdb_id' => $tmdb, 'titulo' => $titulo]);
    }

    private function serie(string $titulo, int $tmdb): Serie
    {
        return Serie::create(['tmdb_id' => $tmdb, 'titulo' => $titulo]);
    }

    private function juego(string $nombre, int $rawg, array $generos = []): Videojuego
    {
        return Videojuego::create(['rawg_id' => $rawg, 'nombre' => $nombre, 'generos' => $generos]);
    }

    // ------------------------------------------------------------------ listas

    public function test_las_listas_requieren_iniciar_sesion(): void
    {
        foreach (['lista_index', 'lista_series_index', 'lista_videojuegos_index', 'perfil_usuario', 'editar_perfil', 'recomendaciones'] as $ruta) {
            $this->get(route($ruta))->assertRedirect(route('login'));
        }
    }

    public function test_la_fecha_de_nacimiento_es_una_fecha_y_se_muestra_en_formato_del_input(): void
    {
        $usuario = $this->usuario();
        $usuario->update(['fecha_nacimiento' => '1995-04-20']);

        $this->assertInstanceOf(\Carbon\CarbonInterface::class, $usuario->fresh()->fecha_nacimiento);

        $this->actingAs($usuario)->get(route('editar_perfil'))
            ->assertOk()
            ->assertSee('name="fecha_nacimiento" value="1995-04-20"', false);
    }

    public function test_el_editar_perfil_funciona_sin_fecha_de_nacimiento(): void
    {
        $this->actingAs($this->usuario())->get(route('editar_perfil'))
            ->assertOk()
            ->assertSee('name="fecha_nacimiento" value=""', false);
    }

    public function test_las_peliculas_se_filtran_por_estado_y_puntuacion(): void
    {
        $usuario = $this->usuario();
        $usuario->peliculas()->attach([
            $this->pelicula('Peli Pendiente', 1)->id => ['estado' => 'pendiente', 'puntuacion' => null],
            $this->pelicula('Peli Vista', 2)->id => ['estado' => 'vista', 'puntuacion' => 4],
            $this->pelicula('Peli Favorita', 3)->id => ['estado' => 'favorito', 'puntuacion' => null],
        ]);

        $ver = fn (string $tipo) => $this->actingAs($usuario)->get(route('lista_index', ['tipo' => $tipo]))->assertOk();

        $ver('pendientes')->assertSee('Peli Pendiente')->assertDontSee('Peli Vista')->assertDontSee('Peli Favorita');
        $ver('vistas')->assertSee('Peli Vista')->assertDontSee('Peli Pendiente');
        $ver('favoritos')->assertSee('Peli Favorita')->assertDontSee('Peli Vista');
        $ver('puntuadas')->assertSee('Peli Vista')->assertDontSee('Peli Pendiente')->assertDontSee('Peli Favorita');
    }

    public function test_cada_usuario_solo_ve_sus_propias_peliculas(): void
    {
        $usuario = $this->usuario();
        $otro = $this->usuario();
        $otro->peliculas()->attach($this->pelicula('Peli Ajena', 1)->id, ['estado' => 'pendiente']);

        $this->actingAs($usuario)->get(route('lista_index'))->assertOk()->assertDontSee('Peli Ajena');
    }

    public function test_las_series_se_filtran_por_estado(): void
    {
        $usuario = $this->usuario();
        $usuario->series()->attach([
            $this->serie('Serie Pendiente', 1)->id => ['estado' => 'pendiente'],
            $this->serie('Serie Favorita', 2)->id => ['estado' => 'favorito'],
        ]);

        $this->actingAs($usuario)->get(route('lista_series_index', ['tipo' => 'favoritos']))
            ->assertOk()->assertSee('Serie Favorita')->assertDontSee('Serie Pendiente');
    }

    public function test_los_videojuegos_se_filtran_por_estado_incluidos_los_jugados(): void
    {
        $usuario = $this->usuario();
        $usuario->videojuegos()->attach([
            $this->juego('Juego Pendiente', 1)->id => ['estado' => 'pendiente'],
            $this->juego('Juego Jugado', 2)->id => ['estado' => 'jugado'],
            $this->juego('Juego Favorito', 3)->id => ['estado' => 'favorito'],
        ]);

        $ver = fn (string $tipo) => $this->actingAs($usuario)->get(route('lista_videojuegos_index', ['tipo' => $tipo]))->assertOk();

        $ver('pendientes')->assertSee('Juego Pendiente')->assertDontSee('Juego Jugado');
        $ver('favoritos')->assertSee('Juego Favorito')->assertDontSee('Juego Jugado');
        $ver('jugados')->assertSee('Juego Jugado')->assertDontSee('Juego Pendiente');
    }

    public function test_crear_una_lista_propia_valida_nombre_y_tipo(): void
    {
        $usuario = $this->usuario();

        $this->actingAs($usuario)->post(route('crear_lista'), ['nombre' => 'Para el finde', 'tipo' => 'pelicula'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('listas', ['user_id' => $usuario->id, 'nombre' => 'Para el finde', 'tipo' => 'pelicula']);

        $this->actingAs($usuario)->post(route('crear_lista'), ['nombre' => '', 'tipo' => 'pelicula'])->assertSessionHasErrors('nombre');
        $this->actingAs($usuario)->post(route('crear_lista'), ['nombre' => 'X', 'tipo' => 'libro'])->assertSessionHasErrors('tipo');
        $this->assertDatabaseCount('listas', 1);
    }

    public function test_una_lista_propia_muestra_sus_peliculas_y_no_las_de_otra_cuenta(): void
    {
        $usuario = $this->usuario();
        $lista = Lista::create(['user_id' => $usuario->id, 'nombre' => 'Mi lista', 'tipo' => 'pelicula']);
        $lista->peliculas()->attach($this->pelicula('Peli En Lista', 1)->id);
        $this->pelicula('Peli Fuera', 2);

        $this->actingAs($usuario)->get(route('lista_index', ['tipo' => $lista->id]))
            ->assertOk()->assertSee('Peli En Lista')->assertDontSee('Peli Fuera');

        // La lista de otro usuario no se puede ver pasando su id
        $ajena = Lista::create(['user_id' => $this->usuario()->id, 'nombre' => 'Ajena', 'tipo' => 'pelicula']);
        $ajena->peliculas()->attach($this->pelicula('Peli Secreta', 3)->id);

        $this->actingAs($usuario)->get(route('lista_index', ['tipo' => $ajena->id]))
            ->assertOk()->assertDontSee('Peli Secreta');
    }

    public function test_quitar_un_elemento_de_una_lista_propia(): void
    {
        $usuario = $this->usuario();
        $lista = Lista::create(['user_id' => $usuario->id, 'nombre' => 'L', 'tipo' => 'serie']);
        $serie = $this->serie('Serie En Lista', 1);
        $lista->series()->attach($serie->id);

        $this->actingAs($usuario)->delete(route('editar_lista', [$lista->id, 'serie', $serie->id]))
            ->assertSessionHas('success');

        $this->assertSame(0, $lista->series()->count());
        $this->assertDatabaseHas('series', ['id' => $serie->id]);
    }

    public function test_no_se_puede_modificar_ni_borrar_la_lista_de_otro_usuario(): void
    {
        $usuario = $this->usuario();
        $ajena = Lista::create(['user_id' => $this->usuario()->id, 'nombre' => 'Ajena', 'tipo' => 'pelicula']);
        $pelicula = $this->pelicula('Peli', 1);
        $ajena->peliculas()->attach($pelicula->id);

        $this->actingAs($usuario)->delete(route('editar_lista', [$ajena->id, 'pelicula', $pelicula->id]))->assertNotFound();
        $this->actingAs($usuario)->delete(route('eliminar_lista', $ajena->id))->assertNotFound();

        $this->assertSame(1, $ajena->peliculas()->count());
        $this->assertDatabaseHas('listas', ['id' => $ajena->id]);
    }

    public function test_eliminar_una_lista_vuelve_a_pendientes_del_modulo_correcto(): void
    {
        $usuario = $this->usuario();

        foreach ([
            ['pelicula', null, 'lista_index'],
            ['serie', 'series', 'lista_series_index'],
            ['videojuego', 'videojuegos', 'lista_videojuegos_index'],
        ] as [$tipo, $modulo, $ruta]) {
            $lista = Lista::create(['user_id' => $usuario->id, 'nombre' => $tipo, 'tipo' => $tipo]);

            $this->actingAs($usuario)->delete(route('eliminar_lista', $lista->id), $modulo ? ['modulo' => $modulo] : [])
                ->assertRedirect(route($ruta, ['tipo' => 'pendientes']));
            $this->assertDatabaseMissing('listas', ['id' => $lista->id]);
        }
    }

    // ------------------------------------------------------------------ perfil

    public function test_el_perfil_muestra_los_datos_y_un_resumen_de_reseñas(): void
    {
        $usuario = User::factory()->create(['name' => 'Ana Perfil', 'role' => 'usuario']);
        $pelicula = $this->pelicula('Peli Reseñada', 1);
        $usuario->peliculas()->attach($pelicula->id, ['estado' => 'favorito']);
        ResenaPelicula::create(['user_id' => $usuario->id, 'pelicula_id' => $pelicula->id, 'contenido' => 'Reseña visible', 'aprobada' => true]);
        $otra = $this->pelicula('Otra', 2);
        ResenaPelicula::create(['user_id' => $usuario->id, 'pelicula_id' => $otra->id, 'contenido' => 'Reseña pendiente', 'aprobada' => false]);

        // El perfil solo muestra un resumen (total y pendientes); el texto está en "Mis reseñas"
        $this->actingAs($usuario)->get(route('perfil_usuario'))
            ->assertOk()->assertSee('Peli Reseñada')->assertSee('1 pendiente de aprobación')
            ->assertDontSee('Reseña visible')->assertDontSee('Reseña pendiente');

        $this->actingAs($usuario)->get(route('index_resena'))
            ->assertOk()->assertSee('Reseña visible')->assertSee('Reseña pendiente');
    }

    public function test_el_usuario_edita_su_perfil(): void
    {
        $usuario = User::factory()->create(['role' => 'usuario']);

        $this->actingAs($usuario)->put(route('actualizar_perfil'), [
            'name' => 'Nuevo Nombre',
            'email' => 'nuevo@correo.test',
            'telefono' => '600123123',
            'biografia' => 'Me gusta el cine',
        ])->assertRedirect(route('editar_perfil'))->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $usuario->id, 'name' => 'Nuevo Nombre', 'email' => 'nuevo@correo.test', 'biografia' => 'Me gusta el cine']);
    }

    public function test_el_perfil_guarda_la_fecha_de_nacimiento(): void
    {
        $usuario = User::factory()->create(['role' => 'usuario']);

        $this->actingAs($usuario)->put(route('actualizar_perfil'), [
            'name' => $usuario->name,
            'email' => $usuario->email,
            'fecha_nacimiento' => '1995-04-20',
        ])->assertSessionHas('success');

        $this->assertStringStartsWith('1995-04-20', (string) $usuario->fresh()->fecha_nacimiento);
    }

    public function test_no_se_puede_usar_el_email_de_otro_usuario(): void
    {
        $otro = User::factory()->create(['email' => 'ocupado@correo.test']);
        $usuario = User::factory()->create(['role' => 'usuario']);

        $this->actingAs($usuario)->put(route('actualizar_perfil'), ['name' => 'X', 'email' => 'ocupado@correo.test'])
            ->assertSessionHasErrors('email');

        $this->assertNotSame('ocupado@correo.test', $usuario->fresh()->email);
    }

    public function test_puede_conservar_su_propio_email(): void
    {
        $usuario = User::factory()->create(['role' => 'usuario']);

        $this->actingAs($usuario)->put(route('actualizar_perfil'), ['name' => 'Otro Nombre', 'email' => $usuario->email])
            ->assertSessionHasNoErrors();

        $this->assertSame('Otro Nombre', $usuario->fresh()->name);
    }

    public function test_la_foto_de_perfil_se_guarda_y_sustituye_a_la_anterior(): void
    {
        Storage::fake('public');
        $usuario = User::factory()->create(['role' => 'usuario']);
        $datos = ['name' => $usuario->name, 'email' => $usuario->email];

        $this->actingAs($usuario)->put(route('actualizar_perfil'), $datos + ['foto' => UploadedFile::fake()->image('a.png')]);
        $primera = $usuario->fresh()->foto;
        Storage::disk('public')->assertExists($primera);

        $this->travel(2)->seconds();
        $this->actingAs($usuario)->put(route('actualizar_perfil'), $datos + ['foto' => UploadedFile::fake()->image('b.jpg')]);

        Storage::disk('public')->assertMissing($primera);
        Storage::disk('public')->assertExists($usuario->fresh()->foto);
    }

    public function test_la_foto_rechaza_archivos_que_no_son_imagen(): void
    {
        Storage::fake('public');
        $usuario = User::factory()->create(['role' => 'usuario']);

        $this->actingAs($usuario)->put(route('actualizar_perfil'), [
            'name' => $usuario->name,
            'email' => $usuario->email,
            'foto' => UploadedFile::fake()->create('virus.php', 10, 'text/x-php'),
        ])->assertSessionHasErrors('foto');

        $this->assertNull($usuario->fresh()->foto);
    }

    // --------------------------------------------------------- recomendaciones

    public function test_las_recomendaciones_usan_los_generos_y_excluyen_lo_ya_visto(): void
    {
        $usuario = $this->usuario();
        $drama = Genero::create(['nombre' => 'Drama']);
        $terror = Genero::create(['nombre' => 'Terror']);

        $vista = $this->pelicula('Peli Vista', 1);
        $vista->generos()->attach($drama->id);
        $usuario->peliculas()->attach($vista->id, ['estado' => 'vista']);

        $mismoGenero = $this->pelicula('Peli Drama Nueva', 2);
        $mismoGenero->generos()->attach($drama->id);
        $otroGenero = $this->pelicula('Peli Terror', 3);
        $otroGenero->generos()->attach($terror->id);

        $this->actingAs($usuario)->get(route('recomendaciones'))
            ->assertOk()->assertSee('Peli Drama Nueva')->assertDontSee('Peli Terror')->assertDontSee('Peli Vista');
    }

    public function test_recomendaciones_de_videojuegos_por_genero(): void
    {
        $usuario = $this->usuario();
        $jugado = $this->juego('Juego Jugado', 1, ['Acción']);
        $usuario->videojuegos()->attach($jugado->id, ['estado' => 'jugado']);
        $this->juego('Juego Accion Nuevo', 2, ['Acción']);
        $this->juego('Juego Puzzle', 3, ['Puzzle']);

        $this->actingAs($usuario)->get(route('recomendaciones'))
            ->assertOk()->assertSee('Juego Accion Nuevo')->assertDontSee('Juego Puzzle')->assertDontSee('Juego Jugado');
    }

    public function test_un_usuario_sin_historial_no_recibe_recomendaciones_aleatorias_de_videojuegos(): void
    {
        $this->juego('Juego Cualquiera', 1, ['Acción']);

        $this->actingAs($this->usuario())->get(route('recomendaciones'))
            ->assertOk()->assertDontSee('Juego Cualquiera');
    }

    // ---------------------------------------------------------- borrar cuenta

    public function test_eliminar_la_cuenta_borra_al_usuario_sus_datos_y_la_foto(): void
    {
        Storage::fake('public');
        $usuario = User::factory()->create(['role' => 'usuario', 'foto' => 'usuarios/1/foto/a.png']);
        Storage::disk('public')->put('usuarios/1/foto/a.png', 'x');
        $lista = Lista::create(['user_id' => $usuario->id, 'nombre' => 'L', 'tipo' => 'pelicula']);
        $pelicula = $this->pelicula('Peli', 1);
        $usuario->peliculas()->attach($pelicula->id, ['estado' => 'vista']);
        ResenaPelicula::create(['user_id' => $usuario->id, 'pelicula_id' => $pelicula->id, 'contenido' => 'Mi reseña', 'aprobada' => true]);

        $this->actingAs($usuario)->delete(route('perfil_eliminar'))
            ->assertRedirect(route('login'))->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $usuario->id]);
        $this->assertDatabaseMissing('listas', ['id' => $lista->id]);
        $this->assertDatabaseMissing('pelicula_user', ['user_id' => $usuario->id]);
        $this->assertDatabaseCount('resenas_peliculas', 0);
        Storage::disk('public')->assertMissing('usuarios/1/foto/a.png');
        $this->assertGuest();
        $this->assertDatabaseHas('peliculas', ['id' => $pelicula->id]);
    }
}
