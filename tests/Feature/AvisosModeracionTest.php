<?php

namespace Tests\Feature;

use App\Models\DenunciaResena;
use App\Models\Pelicula;
use App\Models\ResenaPelicula;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvisosModeracionTest extends TestCase
{
    use RefreshDatabase;

    private function resena(User $autor, bool $aprobada = false): ResenaPelicula
    {
        return ResenaPelicula::create([
            'user_id' => $autor->id,
            'pelicula_id' => Pelicula::create(['tmdb_id' => random_int(1, 99999), 'titulo' => 'Peli Avisada'])->id,
            'contenido' => 'Mi opinión', 'aprobada' => $aprobada,
        ]);
    }

    private function datosAviso(User $u): array
    {
        return $u->notifications()->latest()->first()->data;
    }

    public function test_al_aprobar_una_resena_el_autor_recibe_un_aviso(): void
    {
        $autor = User::factory()->create();
        $resena = $this->resena($autor);
        $gestor = User::factory()->create(['role' => 'gestor']);

        $this->actingAs($gestor)->post(route('aprobar_resenas', ['peliculas', $resena->id]))->assertSessionHas('success');

        $this->assertSame(1, $autor->notifications()->count());
        $this->assertSame('Reseña aprobada', $this->datosAviso($autor)['titulo']);
        $this->assertStringContainsString('Peli Avisada', $this->datosAviso($autor)['texto']);
    }

    public function test_al_rechazar_una_resena_el_autor_recibe_un_aviso(): void
    {
        $autor = User::factory()->create();
        $resena = $this->resena($autor);
        $gestor = User::factory()->create(['role' => 'gestor']);

        $this->actingAs($gestor)->delete(route('eliminar_resenas_gestor', ['peliculas', $resena->id]));

        $this->assertDatabaseMissing('resenas_peliculas', ['id' => $resena->id]);
        $this->assertSame('Reseña eliminada', $this->datosAviso($autor)['titulo']);
    }

    public function test_una_denuncia_fundada_avisa_al_autor_con_el_motivo_y_al_denunciante(): void
    {
        $autor = User::factory()->create();
        $denunciante = User::factory()->create();
        $resena = $this->resena($autor, true);
        DenunciaResena::create(['user_id' => $denunciante->id, 'tipo' => 'pelicula', 'resena_id' => $resena->id, 'motivo' => 'spam']);
        $gestor = User::factory()->create(['role' => 'gestor']);

        $this->actingAs($gestor)->delete(route('denuncias_eliminar', ['pelicula', $resena->id]));

        $this->assertStringContainsString('spam o publicidad', $this->datosAviso($autor)['texto']);
        $this->assertSame('Denuncia revisada', $this->datosAviso($denunciante)['titulo']);
        $this->assertStringContainsString('eliminado', $this->datosAviso($denunciante)['texto']);
    }

    public function test_descartar_una_denuncia_avisa_al_denunciante_y_no_al_autor(): void
    {
        $autor = User::factory()->create();
        $denunciante = User::factory()->create();
        $resena = $this->resena($autor, true);
        DenunciaResena::create(['user_id' => $denunciante->id, 'tipo' => 'pelicula', 'resena_id' => $resena->id, 'motivo' => 'ofensivo']);
        $gestor = User::factory()->create(['role' => 'gestor']);

        $this->actingAs($gestor)->post(route('denuncias_descartar', ['pelicula', $resena->id]));

        $this->assertStringContainsString('no incumple', $this->datosAviso($denunciante)['texto']);
        $this->assertSame(0, $autor->notifications()->count());
    }

    public function test_cambiar_el_rol_y_desbloquear_avisan_al_usuario(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $u = User::factory()->create(['bloqueado' => true]);

        $this->actingAs($admin)->post(route('admin_cambiar_rol', $u->id), ['role' => 'gestor']);
        $this->actingAs($admin)->post(route('admin_desbloquear', $u->id));

        $titulos = $u->notifications()->pluck('data')->pluck('titulo')->all();
        $this->assertContains('Cambio de rol', $titulos);
        $this->assertContains('Cuenta reactivada', $titulos);
    }

    public function test_la_bandeja_muestra_los_avisos_los_marca_como_leidos_y_se_puede_vaciar(): void
    {
        $autor = User::factory()->create();
        $resena = $this->resena($autor);
        $gestor = User::factory()->create(['role' => 'gestor']);
        $this->actingAs($gestor)->post(route('aprobar_resenas', ['peliculas', $resena->id]));

        $this->actingAs($autor)->get(route('usuarios_buscar'))->assertSee('1 sin leer');
        $this->actingAs($autor)->get(route('avisos'))->assertOk()->assertSee('Reseña aprobada')->assertSee('Nuevo');
        $this->assertSame(0, $autor->unreadNotifications()->count());
        $this->actingAs($autor)->get(route('avisos'))->assertOk()->assertDontSee('>Nuevo<', false);

        $this->actingAs($autor)->delete(route('avisos_vaciar'))->assertRedirect(route('avisos'));
        $this->assertSame(0, $autor->notifications()->count());
    }

    public function test_los_avisos_son_privados_de_cada_usuario(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $resena = $this->resena($a);
        $this->actingAs(User::factory()->create(['role' => 'gestor']))->post(route('aprobar_resenas', ['peliculas', $resena->id]));

        $this->actingAs($b)->get(route('avisos'))->assertOk()->assertDontSee('Peli Avisada');
    }

    public function test_hay_que_iniciar_sesion_para_ver_los_avisos(): void
    {
        $this->get(route('avisos'))->assertRedirect(route('login'));
    }

    public function test_el_dashboard_del_admin_muestra_las_nuevas_metricas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $autor = User::factory()->create();
        $this->resena($autor);
        $this->resena($autor, true);

        $this->actingAs($admin)->get(route('admin_index'))->assertOk()
            ->assertSee('Requiere atención')->assertSee('reseñas por moderar')->assertSee('denuncias sin resolver')
            ->assertSee('Usuarios por rol')->assertSee('Reseñas por catálogo')->assertSee('Más reseñados')
            ->assertSee('Comunidad')->assertSee('Últimas acciones del equipo')->assertSee('Peli Avisada');
    }
}
