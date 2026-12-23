<?php

namespace Tests\Feature;

use App\Models\ContenidoControl;
use App\Models\PalabraProhibida;
use App\Models\Pelicula;
use App\Models\RegistroAccion;
use App\Models\ResenaPelicula;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ModeracionAvanzadaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.tmdb.base_url' => 'https://tmdb.test/3', 'services.tmdb.token' => 'token-falso']);
    }

    // ---------- Bloqueo temporal ----------

    public function test_el_gestor_bloquea_unos_dias_con_motivo_y_se_ve_en_el_login(): void
    {
        $gestor = User::factory()->create(['role' => 'gestor']);
        $usuario = User::factory()->create();

        $this->actingAs($gestor)
            ->post(route('gestor_bloquear_usuario', $usuario->id), ['dias' => 3, 'motivo' => 'Lenguaje ofensivo'])
            ->assertSessionHas('success');

        $usuario->refresh();
        $this->assertTrue((bool) $usuario->bloqueado);
        $this->assertTrue($usuario->bloqueado_hasta->between(now()->addDays(3)->subMinute(), now()->addDays(3)->addMinute()));
        $this->assertSame('Lenguaje ofensivo', $usuario->motivo_bloqueo);

        auth()->logout();
        $this->post(route('iniciar_sesion'), ['email' => $usuario->email, 'password' => 'password'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertStringContainsString('Lenguaje ofensivo', session('errors')->first('login'));
        $this->assertStringContainsString($usuario->bloqueado_hasta->timezone('Europe/Madrid')->format('d/m/Y'), session('errors')->first('login'));
    }

    public function test_el_bloqueo_sin_duracion_es_indefinido_y_queda_en_el_registro(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $usuario = User::factory()->create();

        $this->actingAs($admin)->post(route('admin_bloquear', $usuario->id), ['dias' => 0]);

        $this->assertNull($usuario->refresh()->bloqueado_hasta);
        $this->assertTrue((bool) $usuario->bloqueado);
        $this->assertDatabaseHas('registro_acciones', ['accion' => 'bloquear', 'objetivo_user_id' => $usuario->id, 'detalle' => 'indefinido']);
    }

    public function test_una_duracion_no_permitida_se_rechaza(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $usuario = User::factory()->create();

        $this->actingAs($admin)->post(route('admin_bloquear', $usuario->id), ['dias' => 999])->assertSessionHasErrors('dias');
        $this->assertFalse((bool) $usuario->refresh()->bloqueado);
    }

    public function test_al_acabar_el_bloqueo_temporal_el_usuario_puede_entrar_y_recibe_un_aviso(): void
    {
        $usuario = User::factory()->create(['bloqueado' => true, 'bloqueado_hasta' => now()->subMinute(), 'motivo_bloqueo' => 'x']);

        $this->post(route('iniciar_sesion'), ['email' => $usuario->email, 'password' => 'password'])->assertRedirect(route('inicio'));

        $this->assertAuthenticatedAs($usuario);
        $usuario->refresh();
        $this->assertFalse((bool) $usuario->bloqueado);
        $this->assertNull($usuario->bloqueado_hasta);
        $this->assertSame('Cuenta reactivada', $usuario->notifications()->first()->data['titulo']);
        $this->assertDatabaseHas('registro_acciones', ['accion' => 'desbloqueo_automatico', 'objetivo_user_id' => $usuario->id]);
    }

    public function test_el_comando_programado_reactiva_solo_los_bloqueos_caducados(): void
    {
        $caducado = User::factory()->create(['bloqueado' => true, 'bloqueado_hasta' => now()->subHour()]);
        $vigente = User::factory()->create(['bloqueado' => true, 'bloqueado_hasta' => now()->addDay()]);
        $indefinido = User::factory()->create(['bloqueado' => true, 'bloqueado_hasta' => null]);

        $this->artisan('usuarios:liberar-bloqueos')->assertSuccessful();

        $this->assertFalse((bool) $caducado->refresh()->bloqueado);
        $this->assertTrue((bool) $vigente->refresh()->bloqueado);
        $this->assertTrue((bool) $indefinido->refresh()->bloqueado);
    }

    public function test_si_bloquean_a_alguien_con_sesion_abierta_se_le_cierra_con_el_motivo(): void
    {
        $usuario = User::factory()->create(['bloqueado' => true, 'bloqueado_hasta' => now()->addDay(), 'motivo_bloqueo' => 'Spam']);
        Cache::put('bloqueos_caducados_revisados', 1, 60);

        $this->actingAs($usuario)->get(route('inicio'))->assertRedirect(route('login'));
        $this->assertStringContainsString('Spam', session('errors')->first('login'));
    }

    public function test_desbloquear_limpia_la_fecha_y_el_motivo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $usuario = User::factory()->create(['bloqueado' => true, 'bloqueado_hasta' => now()->addDay(), 'motivo_bloqueo' => 'Spam']);

        $this->actingAs($admin)->post(route('admin_desbloquear', $usuario->id));

        $usuario->refresh();
        $this->assertFalse((bool) $usuario->bloqueado);
        $this->assertNull($usuario->bloqueado_hasta);
        $this->assertNull($usuario->motivo_bloqueo);
    }

    // ---------- Palabras prohibidas ----------

    public function test_el_admin_gestiona_las_palabras_y_el_gestor_no_entra(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin_palabras_guardar'), ['palabra' => '  Caca '])->assertSessionHas('success');
        $this->assertDatabaseHas('palabras_prohibidas', ['palabra' => 'caca']);
        $this->get(route('admin_palabras'))->assertOk()->assertSee('caca');

        $this->post(route('admin_palabras_guardar'), ['palabra' => 'CACA'])->assertSessionHasErrors('palabra');

        $id = PalabraProhibida::first()->id;
        $this->delete(route('admin_palabras_eliminar', $id))->assertSessionHas('success');
        $this->assertDatabaseCount('palabras_prohibidas', 0);

        $this->actingAs(User::factory()->create(['role' => 'gestor']))->get(route('admin_palabras'))->assertForbidden();
    }

    public function test_una_reseña_con_palabra_prohibida_se_rechaza_sin_importar_mayusculas_ni_tildes(): void
    {
        PalabraProhibida::create(['palabra' => 'estúpido']);
        Http::fake(['tmdb.test/3/movie/550*' => Http::response(['id' => 550, 'title' => 'El club', 'poster_path' => '/p.jpg', 'release_date' => '1999-10-15'])]);
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->post(route('guardar_resena'), ['pelicula_id' => 550, 'contenido' => 'Qué película tan ESTUPIDO, ¡madre mía!'])
            ->assertSessionHasErrors('contenido');
        $this->assertDatabaseCount('resenas_peliculas', 0);
    }

    public function test_solo_salta_con_la_palabra_completa(): void
    {
        PalabraProhibida::create(['palabra' => 'caca']);
        Http::fake(['tmdb.test/3/movie/550*' => Http::response(['id' => 550, 'title' => 'El club', 'poster_path' => '/p.jpg', 'release_date' => '1999-10-15'])]);

        $this->actingAs(User::factory()->create())
            ->post(route('guardar_resena'), ['pelicula_id' => 550, 'contenido' => 'Una cacatúa preciosa en la película'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('resenas_peliculas', 1);
    }

    public function test_editar_una_reseña_tambien_comprueba_las_palabras(): void
    {
        PalabraProhibida::create(['palabra' => 'horrible']);
        $autor = User::factory()->create();
        $pelicula = Pelicula::create(['tmdb_id' => 550, 'titulo' => 'El club']);
        $resena = ResenaPelicula::create(['user_id' => $autor->id, 'pelicula_id' => $pelicula->id, 'contenido' => 'Me gustó', 'aprobada' => true]);

        $this->actingAs($autor)->put(route('actualizar_resena', $resena->id), ['contenido' => 'Es horrible'])->assertSessionHasErrors('contenido');
        $this->assertSame('Me gustó', $resena->refresh()->contenido);
    }

    // ---------- Historial por usuario ----------

    public function test_el_historial_muestra_acciones_resenas_y_estado(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'nombre_usuario' => 'jefa']);
        $usuario = User::factory()->create(['nombre_usuario' => 'trasto']);
        $pelicula = Pelicula::create(['tmdb_id' => 7, 'titulo' => 'Película Histórica']);
        ResenaPelicula::create(['user_id' => $usuario->id, 'pelicula_id' => $pelicula->id, 'contenido' => 'Opinión del trasto', 'aprobada' => false]);

        $this->actingAs($admin)->post(route('admin_bloquear', $usuario->id), ['dias' => 7, 'motivo' => 'Insultos']);
        $this->post(route('admin_cambiar_rol', $usuario->id), ['role' => 'gestor']);

        $this->get(route('usuario_historial', $usuario->id))
            ->assertOk()
            ->assertSee('Historial de trasto')
            ->assertSee('Insultos')
            ->assertSee('Película Histórica')
            ->assertSee('Opinión del trasto')
            ->assertSee('Pendiente')
            ->assertSee('Bloqueó a un usuario')
            ->assertSee('Cambió el rol');
    }

    public function test_el_historial_no_mezcla_acciones_de_otros_usuarios(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $a = User::factory()->create(['nombre_usuario' => 'ana']);
        $b = User::factory()->create(['nombre_usuario' => 'beto']);
        $this->actingAs($admin)->post(route('admin_bloquear', $a->id), ['dias' => 1, 'motivo' => 'Motivo de Ana']);

        $this->get(route('usuario_historial', $b->id))->assertOk()->assertDontSee('Motivo de Ana')->assertSee('historial limpio');
    }

    public function test_el_gestor_no_ve_el_historial_de_un_admin_y_el_usuario_normal_no_entra(): void
    {
        $gestor = User::factory()->create(['role' => 'gestor']);
        $admin = User::factory()->create(['role' => 'admin']);
        $normal = User::factory()->create();

        $this->actingAs($gestor)->get(route('usuario_historial', $admin->id))->assertForbidden();
        $this->get(route('usuario_historial', $normal->id))->assertOk();
        $this->actingAs($normal)->get(route('usuario_historial', $normal->id))->assertForbidden();
    }

    // ---------- Gestión del catálogo ----------

    public function test_el_catalogo_lista_busca_y_filtra_por_ocultos(): void
    {
        $gestor = User::factory()->create(['role' => 'gestor']);
        $visible = Pelicula::create(['tmdb_id' => 1, 'titulo' => 'Matrix Visible']);
        Pelicula::create(['tmdb_id' => 2, 'titulo' => 'Matrix Oculta']);
        Pelicula::create(['tmdb_id' => 3, 'titulo' => 'Otra Cosa']);
        ContenidoControl::create(['tipo' => 'pelicula', 'api_id' => 2, 'visible' => false]);
        ResenaPelicula::create(['user_id' => User::factory()->create()->id, 'pelicula_id' => $visible->id, 'contenido' => 'Buena', 'aprobada' => false]);

        $this->actingAs($gestor)->get(route('catalogo_gestion'))
            ->assertOk()->assertSee('Matrix Visible')->assertSee('Matrix Oculta')->assertSee('Otra Cosa')->assertSee('1 por moderar');

        $this->get(route('catalogo_gestion', ['buscar' => 'matrix']))->assertSee('Matrix Visible')->assertDontSee('Otra Cosa');
        $this->get(route('catalogo_gestion', ['estado' => 'ocultos']))->assertSee('Matrix Oculta')->assertDontSee('Matrix Visible');
        $this->get(route('catalogo_gestion', ['estado' => 'visibles']))->assertDontSee('Matrix Oculta')->assertSee('Otra Cosa');
    }

    public function test_desde_el_catalogo_se_oculta_y_se_muestra_un_titulo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Pelicula::create(['tmdb_id' => 5, 'titulo' => 'Peli Cinco']);

        $this->actingAs($admin)->post(route('pelicula_ocultar'), ['pelicula_id' => 5]);
        $this->assertDatabaseHas('contenido_control', ['tipo' => 'pelicula', 'api_id' => 5, 'visible' => false]);
        $this->get(route('catalogo_gestion', ['estado' => 'ocultos']))->assertSee('Peli Cinco');

        $this->post(route('pelicula_mostrar'), ['pelicula_id' => 5]);
        $this->assertDatabaseHas('contenido_control', ['tipo' => 'pelicula', 'api_id' => 5, 'visible' => true]);
    }

    public function test_el_catalogo_es_solo_para_el_equipo(): void
    {
        $this->actingAs(User::factory()->create())->get(route('catalogo_gestion'))->assertForbidden();
    }
}
