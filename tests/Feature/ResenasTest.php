<?php

namespace Tests\Feature;

use App\Models\Pelicula;
use App\Models\ResenaPelicula;
use App\Models\ResenaSerie;
use App\Models\Serie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ResenasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Los tests nunca llaman a TMDB de verdad
        config(['services.tmdb.base_url' => 'https://tmdb.test/3', 'services.tmdb.token' => 'token-falso']);
    }

    private function fakeTmdbCorrecto(): void
    {
        Http::fake([
            'tmdb.test/3/movie/550*' => Http::response([
                'id' => 550,
                'title' => 'El club de la lucha',
                'overview' => 'Una sinopsis.',
                'poster_path' => '/poster.jpg',
                'release_date' => '1999-10-15',
                'vote_average' => 8.4,
            ]),
        ]);
    }

    private function resenaPendiente(User $autor): ResenaPelicula
    {
        $pelicula = Pelicula::create(['tmdb_id' => 550, 'titulo' => 'El club de la lucha']);

        return ResenaPelicula::create([
            'user_id' => $autor->id,
            'pelicula_id' => $pelicula->id,
            'contenido' => 'Muy buena película',
            'aprobada' => false,
        ]);
    }

    public function test_una_resena_nueva_queda_pendiente_y_guarda_la_pelicula(): void
    {
        $this->fakeTmdbCorrecto();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('guardar_resena'), ['pelicula_id' => 550, 'contenido' => 'Me ha encantado'])
            ->assertRedirect(route('ver_detalle_pelicula', 550))
            ->assertSessionHas('mensaje');

        $this->assertDatabaseHas('peliculas', ['tmdb_id' => 550, 'titulo' => 'El club de la lucha']);
        $this->assertDatabaseHas('resenas_peliculas', [
            'user_id' => $user->id,
            'contenido' => 'Me ha encantado',
            'aprobada' => false,
        ]);
    }

    public function test_una_resena_demasiado_corta_no_se_guarda(): void
    {
        $this->fakeTmdbCorrecto();

        $this->actingAs(User::factory()->create())
            ->post(route('guardar_resena'), ['pelicula_id' => 550, 'contenido' => 'ok'])
            ->assertSessionHasErrors('contenido');

        $this->assertDatabaseCount('resenas_peliculas', 0);
    }

    public function test_si_tmdb_falla_no_se_guarda_nada_y_se_responde_503(): void
    {
        Http::fake(['tmdb.test/*' => Http::response([], 500)]);

        $this->actingAs(User::factory()->create())
            ->post(route('guardar_resena'), ['pelicula_id' => 550, 'contenido' => 'Me ha encantado'])
            ->assertStatus(503);

        // Ni película con campos vacíos ni reseña huérfana
        $this->assertDatabaseCount('peliculas', 0);
        $this->assertDatabaseCount('resenas_peliculas', 0);
    }

    public function test_si_tmdb_falla_no_se_pisa_una_pelicula_ya_guardada(): void
    {
        $pelicula = Pelicula::create(['tmdb_id' => 550, 'titulo' => 'El club de la lucha']);
        Http::fake(['tmdb.test/*' => Http::response([], 500)]);

        $this->actingAs(User::factory()->create())
            ->post(route('guardar_resena'), ['pelicula_id' => 550, 'contenido' => 'Me ha encantado'])
            ->assertStatus(503);

        $this->assertSame('El club de la lucha', $pelicula->fresh()->titulo);
    }

    public function test_un_invitado_no_puede_escribir_resenas(): void
    {
        $this->post(route('guardar_resena'), ['pelicula_id' => 550, 'contenido' => 'Hola'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('resenas_peliculas', 0);
    }

    public function test_el_gestor_puede_aprobar_una_resena(): void
    {
        $resena = $this->resenaPendiente(User::factory()->create());

        $this->actingAs(User::factory()->create(['role' => 'gestor']))
            ->post(route('aprobar_resenas', ['peliculas', $resena->id]))
            ->assertSessionHas('success');

        $this->assertTrue((bool) $resena->fresh()->aprobada);
    }

    public function test_un_usuario_normal_no_puede_aprobar_resenas(): void
    {
        $resena = $this->resenaPendiente(User::factory()->create());

        $this->actingAs(User::factory()->create(['role' => 'usuario']))
            ->post(route('aprobar_resenas', ['peliculas', $resena->id]))
            ->assertForbidden();

        $this->assertFalse((bool) $resena->fresh()->aprobada);
    }

    public function test_el_gestor_solo_ve_en_su_lista_las_resenas_pendientes(): void
    {
        $autor = User::factory()->create(['name' => 'Autora Visible']);
        $pendiente = $this->resenaPendiente($autor);
        $aprobada = ResenaPelicula::create([
            'user_id' => $autor->id,
            'pelicula_id' => $pendiente->pelicula_id,
            'contenido' => 'Reseña ya aprobada',
            'aprobada' => true,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'gestor']))
            ->get(route('gestor_peliculas'))
            ->assertOk()
            ->assertSee('Muy buena película')
            ->assertDontSee('Reseña ya aprobada');
    }

    public function test_un_usuario_puede_borrar_su_resena(): void
    {
        $user = User::factory()->create();
        $resena = $this->resenaPendiente($user);

        $this->actingAs($user)
            ->delete(route('eliminar_resena', $resena->id))
            ->assertRedirect(route('index_resena'));

        $this->assertDatabaseMissing('resenas_peliculas', ['id' => $resena->id]);
    }

    public function test_un_usuario_no_puede_borrar_la_resena_de_otro(): void
    {
        $resena = $this->resenaPendiente(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->delete(route('eliminar_resena', $resena->id))
            ->assertNotFound();

        $this->assertDatabaseHas('resenas_peliculas', ['id' => $resena->id]);
    }

    public function test_aprobar_y_borrar_respetan_el_tipo_cuando_los_ids_coinciden(): void
    {
        $autor = User::factory()->create();
        $gestor = User::factory()->create(['role' => 'gestor']);
        $resenaPelicula = $this->resenaPendiente($autor);
        $serie = Serie::create(['tmdb_id' => 1, 'titulo' => 'Una serie']);
        $resenaSerie = ResenaSerie::create([
            'user_id' => $autor->id,
            'serie_id' => $serie->id,
            'contenido' => 'Muy buena serie',
            'aprobada' => false,
        ]);

        // Mismo id en las dos tablas: es el caso que antes fallaba
        $this->assertSame($resenaPelicula->id, $resenaSerie->id);

        $this->actingAs($gestor)->post(route('aprobar_resenas', ['series', $resenaSerie->id]));

        $this->assertTrue((bool) $resenaSerie->fresh()->aprobada);
        $this->assertFalse((bool) $resenaPelicula->fresh()->aprobada);

        $this->actingAs($gestor)->delete(route('eliminar_resenas_gestor', ['series', $resenaSerie->id]));

        $this->assertDatabaseMissing('resenas_series', ['id' => $resenaSerie->id]);
        $this->assertDatabaseHas('resenas_peliculas', ['id' => $resenaPelicula->id]);
    }

    public function test_un_tipo_de_resena_desconocido_no_existe(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'gestor']))
            ->post('/gestor/resenas/otracosa/1/aprobar')
            ->assertNotFound();
    }

    public function test_el_autor_ve_su_resena_pendiente_en_la_ficha_y_los_demas_no(): void
    {
        $this->fakeTmdbCorrecto();
        $autor = User::factory()->create();
        $this->resenaPendiente($autor);

        $this->actingAs($autor)->get(route('ver_detalle_pelicula', 550))->assertOk()
            ->assertSee('Tu reseña')->assertSee('Pendiente de aprobación')->assertSee('Muy buena película')
            ->assertSee('Editar')->assertDontSee('Publicar');

        $this->actingAs(User::factory()->create())->get(route('ver_detalle_pelicula', 550))->assertOk()
            ->assertDontSee('Muy buena película')->assertSee('Publicar');
    }

    public function test_publicar_dos_veces_actualiza_la_misma_resena(): void
    {
        $this->fakeTmdbCorrecto();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('guardar_resena'), ['pelicula_id' => 550, 'contenido' => 'Primera versión']);
        $this->actingAs($user)->post(route('guardar_resena'), ['pelicula_id' => 550, 'contenido' => 'Segunda versión']);

        $this->assertSame(1, ResenaPelicula::count());
        $this->assertDatabaseHas('resenas_peliculas', ['contenido' => 'Segunda versión', 'aprobada' => false]);
    }

    public function test_editar_la_resena_la_devuelve_a_moderacion_y_solo_su_autor_puede(): void
    {
        $autor = User::factory()->create();
        $resena = $this->resenaPendiente($autor);
        $resena->update(['aprobada' => true]);

        $this->actingAs(User::factory()->create())
            ->put(route('actualizar_resena', $resena->id), ['contenido' => 'Intento ajeno'])->assertNotFound();

        $this->actingAs($autor)->from(route('ver_detalle_pelicula', 550))
            ->put(route('actualizar_resena', $resena->id), ['contenido' => 'Texto corregido'])
            ->assertRedirect(route('ver_detalle_pelicula', 550))->assertSessionHas('mensaje');

        $this->assertDatabaseHas('resenas_peliculas', ['id' => $resena->id, 'contenido' => 'Texto corregido', 'aprobada' => false]);

        $this->actingAs($autor)->put(route('actualizar_resena', $resena->id), ['contenido' => 'a'])->assertSessionHasErrors('contenido');
    }

    public function test_borrar_desde_la_ficha_vuelve_a_la_ficha(): void
    {
        $autor = User::factory()->create();
        $resena = $this->resenaPendiente($autor);

        $this->actingAs($autor)->from(route('ver_detalle_pelicula', 550))
            ->delete(route('eliminar_resena', $resena->id), ['origen' => 'ficha'])
            ->assertRedirect(route('ver_detalle_pelicula', 550));

        $this->assertDatabaseMissing('resenas_peliculas', ['id' => $resena->id]);
    }

    public function test_la_ficha_muestra_el_resumen_y_las_estrellas_de_cada_autor(): void
    {
        $this->fakeTmdbCorrecto();
        $autor = User::factory()->create();
        $otro = User::factory()->create();
        $resena = $this->resenaPendiente($autor);
        $resena->update(['aprobada' => true]);
        $pelicula = Pelicula::first();
        $pelicula->usuarios()->attach($autor->id, ['estado' => 'vista', 'puntuacion' => 5]);
        $pelicula->usuarios()->attach($otro->id, ['estado' => 'vista', 'puntuacion' => 4]);

        $this->actingAs($otro)->get(route('ver_detalle_pelicula', 550))->assertOk()
            ->assertSee('1 reseña')
            ->assertSee('4.5/5')->assertSee('2 votos')
            ->assertSee('Puntuación: 5 de 5')->assertSee('Muy buena película');
    }
}
