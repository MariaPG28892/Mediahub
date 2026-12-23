<?php

namespace Tests\Feature;

use App\Models\ContenidoControl;
use App\Models\Pelicula;
use App\Models\ResenaPelicula;
use App\Models\ResenaSerie;
use App\Models\ResenaVideojuego;
use App\Models\Serie;
use App\Models\User;
use App\Models\Videojuego;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Paneles del gestor y del admin: estadísticas, listados de usuarios,
 * búsqueda, bloqueos, reseñas pendientes y contenido oculto.
 */
class GestorAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tmdb.base_url' => 'https://tmdb.test/3',
            'services.tmdb.token' => 'token-falso',
            'services.rawg.base_url' => 'https://rawg.test/api',
            'services.rawg.key' => 'clave-falsa',
        ]);
    }

    private function como(string $rol): User
    {
        $user = User::factory()->create(['role' => $rol]);
        $this->actingAs($user);

        return $user;
    }

    private function resenaPendiente(string $tipo, User $autor, bool $aprobada = false): void
    {
        match ($tipo) {
            'peliculas' => ResenaPelicula::create([
                'user_id' => $autor->id,
                'pelicula_id' => Pelicula::create(['tmdb_id' => 1, 'titulo' => 'Peli Uno'])->id,
                'contenido' => 'Reseña de película pendiente', 'aprobada' => $aprobada,
            ]),
            'series' => ResenaSerie::create([
                'user_id' => $autor->id,
                'serie_id' => Serie::create(['tmdb_id' => 2, 'titulo' => 'Serie Uno'])->id,
                'contenido' => 'Reseña de serie pendiente', 'aprobada' => $aprobada,
            ]),
            'videojuegos' => ResenaVideojuego::create([
                'user_id' => $autor->id,
                'videojuego_id' => Videojuego::create(['rawg_id' => 3, 'nombre' => 'Juego Uno'])->id,
                'contenido' => 'Reseña de juego pendiente', 'aprobada' => $aprobada,
            ]),
        };
    }

    // ---------------------------------------------------------------- admin: estadísticas

    public function test_el_panel_del_admin_cuenta_usuarios_bloqueados_y_resenas_pendientes(): void
    {
        $admin = $this->como('admin');
        $activo = User::factory()->create(['ultimo_login' => now()->subDays(2)]);
        User::factory()->create(['ultimo_login' => now()->subDays(30)]);
        User::factory()->create(['bloqueado' => true]);

        $this->resenaPendiente('peliculas', $activo);
        $this->resenaPendiente('series', $activo);
        $this->resenaPendiente('videojuegos', $activo, true); // aprobada: no cuenta

        $this->get(route('admin_index'))
            ->assertOk()
            ->assertSeeInOrder(['<span class="stat-num">1</span>', 'usuarios activos recientemente'], false)
            ->assertSeeInOrder(['<span class="stat-num">4</span>', 'usuarios registrados'], false)
            ->assertSeeInOrder(['<span class="adm-atencion-n">2</span>', 'reseñas por moderar'], false)
            ->assertSeeInOrder(['<span class="adm-atencion-n">1</span>', 'usuarios bloqueados'], false);

    }

    // ---------------------------------------------------------------- admin: usuarios

    public function test_el_admin_ve_el_listado_de_usuarios(): void
    {
        $this->como('admin');
        User::factory()->create(['nombre_usuario' => 'ana_lopez']);

        $this->get(route('admin_usuarios'))->assertOk()->assertSee('ana_lopez');
    }

    public function test_el_admin_busca_usuarios_por_nombre_de_usuario(): void
    {
        $this->como('admin');
        User::factory()->create(['nombre_usuario' => 'ana_lopez']);
        User::factory()->create(['nombre_usuario' => 'luis_perez']);

        $this->get(route('admin_buscar_usuarios', ['buscar' => 'ana']))
            ->assertOk()
            ->assertSee('ana_lopez')
            ->assertDontSee('luis_perez');
    }

    public function test_una_busqueda_sin_texto_lista_a_todos(): void
    {
        $this->como('admin');
        User::factory()->create(['nombre_usuario' => 'ana_lopez']);
        User::factory()->create(['nombre_usuario' => 'luis_perez']);

        $this->get(route('admin_buscar_usuarios'))
            ->assertSee('ana_lopez')->assertSee('luis_perez');
    }

    public function test_el_listado_de_usuarios_filtra_por_rol_estado_y_email(): void
    {
        $this->como('admin');
        User::factory()->create(['nombre_usuario' => 'gestora_uno', 'role' => 'gestor']);
        User::factory()->create(['nombre_usuario' => 'bloqueado_uno', 'bloqueado' => true]);
        User::factory()->create(['nombre_usuario' => 'normal_uno', 'email' => 'raro@ejemplo.test']);

        $this->get(route('admin_usuarios', ['rol' => 'gestor']))
            ->assertSee('gestora_uno')->assertDontSee('normal_uno');
        $this->get(route('admin_usuarios', ['estado' => 'bloqueado']))
            ->assertSee('bloqueado_uno')->assertDontSee('gestora_uno');
        $this->get(route('admin_usuarios', ['buscar' => 'raro@ejemplo']))
            ->assertSee('normal_uno')->assertDontSee('gestora_uno');
    }

    public function test_el_listado_protege_a_los_admins_y_permite_volver_a_usuario(): void
    {
        $this->como('admin');
        $gestor = User::factory()->create(['role' => 'gestor']);

        $this->get(route('admin_usuarios'))
            ->assertSee('Cuenta protegida')
            ->assertSee('<option value="usuario"', false);

        $this->post(route('admin_cambiar_rol', $gestor->id), ['role' => 'usuario'])->assertSessionHas('success');
        $this->assertSame('usuario', $gestor->fresh()->role);
    }

    public function test_la_moderacion_muestra_pestanas_con_pendientes_y_seleccion_masiva(): void
    {
        $this->como('admin');
        $autor = User::factory()->create();
        $this->resenaPendiente('peliculas', $autor);

        $this->get(route('admin_peliculas'))
            ->assertOk()
            ->assertSee('Reseña de película pendiente')
            ->assertSee('data-todas', false)
            ->assertSee('assets/js/pages/gestor/moderacion.js', false)
            ->assertSee(route('admin_series'), false);
    }

    public function test_se_aprueban_varias_resenas_a_la_vez(): void
    {
        $this->como('gestor');
        $autor = User::factory()->create();
        $a = ResenaPelicula::create(['user_id' => $autor->id, 'pelicula_id' => Pelicula::create(['tmdb_id' => 11, 'titulo' => 'A'])->id, 'contenido' => 'uno', 'aprobada' => false]);
        $b = ResenaPelicula::create(['user_id' => $autor->id, 'pelicula_id' => Pelicula::create(['tmdb_id' => 12, 'titulo' => 'B'])->id, 'contenido' => 'dos', 'aprobada' => false]);
        $c = ResenaPelicula::create(['user_id' => $autor->id, 'pelicula_id' => Pelicula::create(['tmdb_id' => 13, 'titulo' => 'C'])->id, 'contenido' => 'tres', 'aprobada' => false]);

        $this->post(route('resenas_masivo', 'peliculas'), ['accion' => 'aprobar', 'ids' => [$a->id, $b->id]])
            ->assertSessionHas('success', '2 reseñas aprobadas');

        $this->assertEquals(1, $a->fresh()->aprobada);
        $this->assertEquals(1, $b->fresh()->aprobada);
        $this->assertEquals(0, $c->fresh()->aprobada);
    }

    public function test_se_eliminan_varias_resenas_a_la_vez_y_se_valida_la_peticion(): void
    {
        $this->como('admin');
        $autor = User::factory()->create();
        $a = ResenaSerie::create(['user_id' => $autor->id, 'serie_id' => Serie::create(['tmdb_id' => 21, 'titulo' => 'S1'])->id, 'contenido' => 'uno', 'aprobada' => false]);
        $b = ResenaSerie::create(['user_id' => $autor->id, 'serie_id' => Serie::create(['tmdb_id' => 22, 'titulo' => 'S2'])->id, 'contenido' => 'dos', 'aprobada' => false]);

        $this->post(route('resenas_masivo', 'series'), ['accion' => 'eliminar'])->assertSessionHasErrors('ids');
        $this->post(route('resenas_masivo', 'series'), ['accion' => 'borrar', 'ids' => [$a->id]])->assertSessionHasErrors('accion');

        $this->post(route('resenas_masivo', 'series'), ['accion' => 'eliminar', 'ids' => [$a->id, $b->id]])
            ->assertSessionHas('success', '2 reseñas eliminadas');
        $this->assertDatabaseCount('resenas_series', 0);
    }

    public function test_un_usuario_normal_no_puede_moderar_en_masa(): void
    {
        $this->como('usuario');

        $this->post(route('resenas_masivo', 'peliculas'), ['accion' => 'aprobar', 'ids' => [1]])->assertForbidden();
    }

    public function test_las_acciones_de_administracion_quedan_en_el_registro(): void
    {
        $admin = $this->como('admin');
        $objetivo = User::factory()->create(['nombre_usuario' => 'victima_1']);

        $this->post(route('admin_bloquear', $objetivo->id));
        $this->post(route('admin_desbloquear', $objetivo->id));
        $this->post(route('admin_cambiar_rol', $objetivo->id), ['role' => 'gestor']);
        $this->delete(route('admin_eliminar', $objetivo->id));

        $this->assertSame(['bloquear', 'desbloquear', 'cambiar_rol', 'eliminar_usuario'], \App\Models\RegistroAccion::orderBy('id')->pluck('accion')->all());
        $this->assertDatabaseHas('registro_acciones', ['accion' => 'cambiar_rol', 'objetivo' => 'victima_1', 'detalle' => 'usuario → gestor', 'user_id' => $admin->id]);
    }

    public function test_la_moderacion_de_resenas_queda_en_el_registro_y_el_admin_la_consulta(): void
    {
        $this->como('admin');
        $autor = User::factory()->create(['nombre_usuario' => 'autora_1']);
        $a = ResenaPelicula::create(['user_id' => $autor->id, 'pelicula_id' => Pelicula::create(['tmdb_id' => 31, 'titulo' => 'P'])->id, 'contenido' => 'uno', 'aprobada' => false]);

        $this->post(route('aprobar_resenas', ['peliculas', $a->id]));

        $this->get(route('admin_registro'))->assertOk()->assertSee('Aprobó reseñas')->assertSee('autora_1');
        $this->get(route('admin_registro', ['accion' => 'bloquear']))->assertOk()->assertDontSee('autora_1');
    }

    public function test_solo_el_admin_ve_el_registro_de_acciones(): void
    {
        $this->como('gestor');
        $this->get(route('admin_registro'))->assertForbidden();
    }

    public function test_el_admin_exporta_usuarios_a_csv_respetando_el_filtro(): void
    {
        $this->como('admin');
        User::factory()->create(['nombre_usuario' => 'gestora_x', 'role' => 'gestor']);
        User::factory()->create(['nombre_usuario' => 'normal_x']);

        $r = $this->get(route('admin_exportar_usuarios', ['rol' => 'gestor']));

        $r->assertOk()->assertDownload('usuarios-' . now()->format('Y-m-d') . '.csv');
        $csv = $r->streamedContent();
        $this->assertStringContainsString('gestora_x', $csv);
        $this->assertStringNotContainsString('normal_x', $csv);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
    }

    public function test_el_csv_de_resenas_filtra_por_estado_y_neutraliza_formulas(): void
    {
        $this->como('admin');
        $autor = User::factory()->create(['nombre_usuario' => 'autor_csv']);
        ResenaPelicula::create(['user_id' => $autor->id, 'pelicula_id' => Pelicula::create(['tmdb_id' => 41, 'titulo' => 'Pendiente P'])->id, 'contenido' => '=HYPERLINK("x")', 'aprobada' => false]);
        ResenaPelicula::create(['user_id' => $autor->id, 'pelicula_id' => Pelicula::create(['tmdb_id' => 42, 'titulo' => 'Aprobada P'])->id, 'contenido' => 'ok', 'aprobada' => true]);

        $csv = $this->get(route('admin_exportar_resenas', ['estado' => 'pendientes']))->assertOk()->streamedContent();

        $this->assertStringContainsString('Pendiente P', $csv);
        $this->assertStringNotContainsString('Aprobada P', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_exportar_el_registro_y_las_exportaciones_son_solo_del_admin(): void
    {
        $this->como('admin');
        \App\Models\RegistroAccion::registrar('bloquear', 'alguien');
        $this->get(route('admin_exportar_registro'))->assertOk();
        $this->assertStringContainsString('alguien', $this->get(route('admin_exportar_registro'))->streamedContent());

        $this->como('gestor');
        $this->get(route('admin_exportar_usuarios'))->assertForbidden();
        $this->get(route('admin_exportar_resenas'))->assertForbidden();
    }

    public function test_la_tabla_de_datos_muestra_usuarios_con_su_estado(): void
    {
        $this->como('admin');
        User::factory()->create(['nombre_usuario' => 'bloqueada_1', 'bloqueado' => true]);

        $this->get(route('admin_index_data_table'))
            ->assertOk()
            ->assertSee('bloqueada_1')
            ->assertSee('Bloqueado')
            ->assertSee('Activo'); // el propio admin
    }

    public function test_la_tabla_de_datos_muestra_el_ultimo_login_con_formato_y_nunca_si_no_hay(): void
    {
        $this->como('admin');
        User::factory()->create(['name' => 'Con Login', 'ultimo_login' => '2024-03-05 14:30:00']);
        User::factory()->create(['name' => 'Sin Login', 'ultimo_login' => null]);

        $this->get(route('admin_index_data_table'))
            ->assertOk()
            ->assertSee('05/03/2024 14:30')
            ->assertSee('data-order="2024-03-05 14:30:00"', false)
            ->assertSee('Nunca');
    }

    public function test_la_tabla_de_datos_filtra_en_la_propia_pagina_sin_formulario_de_busqueda(): void
    {
        $this->como('admin');

        $this->get(route('admin_index_data_table'))
            ->assertOk()
            ->assertSee('id="buscadorTabla"', false)
            ->assertSee('assets/js/pages/admin/data-table-usuarios.js', false)
            ->assertDontSee(route('admin_buscar_usuarios'), false);
    }

    public function test_el_admin_puede_desbloquear_a_un_usuario(): void
    {
        $this->como('admin');
        $user = User::factory()->create(['bloqueado' => true]);

        $this->post(route('admin_desbloquear', $user->id))->assertSessionHas('success');

        $this->assertFalse((bool) $user->fresh()->bloqueado);
    }

    public function test_los_usuarios_inexistentes_dan_404(): void
    {
        $this->como('admin');

        $this->post(route('admin_bloquear', 9999))->assertNotFound();
        $this->post(route('admin_cambiar_rol', 9999), ['role' => 'gestor'])->assertNotFound();
        $this->delete(route('admin_eliminar', 9999))->assertNotFound();
    }

    public function test_el_admin_puede_promocionar_a_un_usuario_a_admin(): void
    {
        $this->como('admin');
        $user = User::factory()->create(['role' => 'usuario']);

        $this->post(route('admin_cambiar_rol', $user->id), ['role' => 'admin'])->assertSessionHas('success');

        $this->assertSame('admin', $user->fresh()->role);
    }

    public function test_el_admin_ve_las_resenas_pendientes_de_cada_tipo(): void
    {
        $this->como('admin');
        $autor = User::factory()->create();
        foreach (['peliculas', 'series', 'videojuegos'] as $tipo) {
            $this->resenaPendiente($tipo, $autor);
        }

        $this->get(route('admin_peliculas'))->assertOk()->assertSee('Reseña de película pendiente');
        $this->get(route('admin_series'))->assertOk()->assertSee('Reseña de serie pendiente');
        $this->get(route('admin_videojuegos'))->assertOk()->assertSee('Reseña de juego pendiente');
    }

    // ---------------------------------------------------------------- gestor

    public function test_el_panel_del_gestor_cuenta_pendientes_y_usuarios(): void
    {
        $this->como('gestor');
        $autor = User::factory()->create(['ultimo_login' => now()]);
        $this->resenaPendiente('peliculas', $autor);
        $this->resenaPendiente('series', $autor);
        $this->resenaPendiente('videojuegos', $autor, true);

        $this->get(route('gestor_index'))
            ->assertOk()
            ->assertSee('Reseña de película pendiente')
            ->assertSee('Reseña de serie pendiente')
            ->assertDontSee('Reseña de juego pendiente');
    }

    public function test_el_gestor_ve_el_listado_de_usuarios(): void
    {
        $this->como('gestor');
        User::factory()->create(['nombre_usuario' => 'ana_lopez']);

        $this->get(route('gestor_usuarios'))->assertOk()->assertSee('ana_lopez');
    }

    public function test_el_gestor_busca_y_filtra_usuarios_sin_ver_a_los_admins(): void
    {
        $this->como('gestor');
        User::factory()->create(['nombre_usuario' => 'jefe_admin', 'role' => 'admin']);
        User::factory()->create(['nombre_usuario' => 'bloq_uno', 'bloqueado' => true]);
        User::factory()->create(['nombre_usuario' => 'libre_uno']);

        $this->get(route('gestor_usuarios'))->assertOk()->assertDontSee('jefe_admin');
        $this->get(route('gestor_usuarios', ['estado' => 'bloqueado']))->assertSee('bloq_uno')->assertDontSee('libre_uno');
        $this->get(route('gestor_usuarios', ['buscar' => 'libre']))->assertSee('libre_uno')->assertDontSee('bloq_uno');
    }

    public function test_el_gestor_puede_desbloquear_pero_no_tocar_a_un_admin(): void
    {
        $this->como('gestor');
        $bloqueado = User::factory()->create(['bloqueado' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'bloqueado' => true]);

        $this->post(route('gestor_desbloquear_usuario', $bloqueado->id))->assertSessionHas('success');
        $this->post(route('gestor_desbloquear_usuario', $admin->id))->assertSessionHas('error');

        $this->assertFalse((bool) $bloqueado->fresh()->bloqueado);
        $this->assertTrue((bool) $admin->fresh()->bloqueado);
    }

    public function test_el_gestor_puede_rechazar_una_resena_y_se_borra(): void
    {
        $this->como('gestor');
        $this->resenaPendiente('series', User::factory()->create());
        $resena = ResenaSerie::first();

        $this->delete(route('eliminar_resenas_gestor', ['series', $resena->id]))->assertSessionHas('success');

        $this->assertDatabaseMissing('resenas_series', ['id' => $resena->id]);
    }

    public function test_aprobar_una_resena_inexistente_no_falla(): void
    {
        $this->como('gestor');

        $this->post(route('aprobar_resenas', ['peliculas', 9999]))->assertRedirect();
    }

    // ---------------------------------------------------------------- contenido oculto

    private function fakeApis(bool $caidas = false): void
    {
        Http::fake(function (Request $request) use ($caidas) {
            if ($caidas) {
                return Http::response([], 500);
            }
            $url = $request->url();

            return match (true) {
                str_contains($url, 'tmdb.test/3/movie/550') => Http::response(['id' => 550, 'title' => 'Peli Oculta', 'poster_path' => '/p.jpg']),
                str_contains($url, 'tmdb.test/3/tv/77') => Http::response(['id' => 77, 'name' => 'Serie Oculta', 'poster_path' => '/s.jpg']),
                str_contains($url, 'rawg.test/api/games/900') => Http::response(['id' => 900, 'name' => 'Juego Oculto', 'background_image' => 'https://img.test/j.jpg']),
                default => Http::response([], 404),
            };
        });
    }

    private function oculto(string $tipo, int $apiId, bool $visible = false): void
    {
        ContenidoControl::create(['tipo' => $tipo, 'api_id' => $apiId, 'visible' => $visible]);
    }

    public function test_la_pantalla_de_contenido_oculto_muestra_titulos_de_los_tres_tipos(): void
    {
        $this->fakeApis();
        $this->oculto('pelicula', 550);
        $this->oculto('serie', 77);
        $this->oculto('videojuego', 900);
        $this->oculto('pelicula', 551, true); // visible: no sale

        $this->como('gestor');

        $this->get(route('contenido_oculto'))
            ->assertOk()
            ->assertSee('Peli Oculta')
            ->assertSee('Serie Oculta')
            ->assertSee('Juego Oculto')
            ->assertSee('ID API: 550')
            ->assertDontSee('ID API: 551');
    }

    public function test_el_contenido_oculto_vacio_muestra_un_aviso(): void
    {
        $this->como('admin');

        $this->get(route('contenido_oculto'))->assertOk()->assertSee('No hay contenido oculto.');
    }

    public function test_el_contenido_oculto_sigue_funcionando_si_las_apis_caen(): void
    {
        $this->fakeApis(caidas: true);
        $this->oculto('pelicula', 550);
        $this->oculto('videojuego', 900);

        $this->como('gestor');

        $this->get(route('contenido_oculto'))
            ->assertOk()
            ->assertSee('ID API: 550')
            ->assertSee('ID API: 900');
    }

    public function test_mostrar_contenido_lo_vuelve_visible_solo_para_ese_tipo(): void
    {
        $this->oculto('pelicula', 5);
        $this->oculto('serie', 5);   // mismo api_id, otro tipo
        $this->como('gestor');

        $this->post(route('contenido_mostrar'), ['id' => 5, 'tipo' => 'pelicula'])->assertSessionHas('success');

        $this->assertTrue((bool) ContenidoControl::where('tipo', 'pelicula')->first()->visible);
        $this->assertFalse((bool) ContenidoControl::where('tipo', 'serie')->first()->visible);
    }

    public function test_un_usuario_normal_no_puede_ver_ni_mostrar_contenido_oculto(): void
    {
        $this->oculto('pelicula', 5);
        $this->como('usuario');

        $this->get(route('contenido_oculto'))->assertForbidden();
        $this->post(route('contenido_mostrar'), ['id' => 5, 'tipo' => 'pelicula'])->assertForbidden();

        $this->assertFalse((bool) ContenidoControl::first()->visible);
    }

    // ---------------------------------------------------------------- bloqueo con sesión abierta

    public function test_un_usuario_bloqueado_con_la_sesion_abierta_pierde_el_acceso(): void
    {
        $this->fakeApis();
        $user = $this->como('usuario');
        $user->forceFill(['bloqueado' => true])->save();

        $this->get(route('inicio_peliculas'))->assertRedirect(route('login'));
    }
}
