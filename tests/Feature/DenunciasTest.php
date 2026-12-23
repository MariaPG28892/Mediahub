<?php

namespace Tests\Feature;

use App\Models\DenunciaResena;
use App\Models\Pelicula;
use App\Models\RegistroAccion;
use App\Models\ResenaPelicula;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DenunciasTest extends TestCase
{
    use RefreshDatabase;

    private function resena(User $autor, bool $aprobada = true): ResenaPelicula
    {
        return ResenaPelicula::create([
            'user_id' => $autor->id,
            'pelicula_id' => Pelicula::create(['tmdb_id' => random_int(1, 99999), 'titulo' => 'Peli X'])->id,
            'contenido' => 'Texto denunciable', 'aprobada' => $aprobada,
        ]);
    }

    public function test_un_usuario_denuncia_una_resena_ajena_una_sola_vez(): void
    {
        $autor = User::factory()->create();
        $yo = User::factory()->create();
        $resena = $this->resena($autor);

        $this->actingAs($yo)->post(route('denunciar_resena', ['pelicula', $resena->id]), ['motivo' => 'spam', 'comentario' => 'es publicidad'])
            ->assertSessionHas('success');
        $this->actingAs($yo)->post(route('denunciar_resena', ['pelicula', $resena->id]), ['motivo' => 'ofensivo']);

        $this->assertDatabaseCount('denuncias_resenas', 1);
        $this->assertDatabaseHas('denuncias_resenas', ['user_id' => $yo->id, 'motivo' => 'spam', 'estado' => 'pendiente']);
    }

    public function test_no_se_puede_denunciar_la_propia_resena_ni_una_no_publicada_ni_sin_motivo(): void
    {
        $autor = User::factory()->create();
        $otro = User::factory()->create();
        $publicada = $this->resena($autor);
        $pendiente = $this->resena($autor, false);

        $this->actingAs($autor)->post(route('denunciar_resena', ['pelicula', $publicada->id]), ['motivo' => 'spam'])->assertForbidden();
        $this->actingAs($otro)->post(route('denunciar_resena', ['pelicula', $pendiente->id]), ['motivo' => 'spam'])->assertNotFound();
        $this->actingAs($otro)->post(route('denunciar_resena', ['pelicula', $publicada->id]), [])->assertSessionHasErrors('motivo');
        $this->assertDatabaseCount('denuncias_resenas', 0);
    }

    public function test_hay_que_iniciar_sesion_para_denunciar(): void
    {
        $resena = $this->resena(User::factory()->create());

        $this->post(route('denunciar_resena', ['pelicula', $resena->id]), ['motivo' => 'spam'])->assertRedirect(route('login'));
    }

    public function test_el_gestor_ve_las_denuncias_agrupadas_y_puede_descartarlas(): void
    {
        $autor = User::factory()->create(['nombre_usuario' => 'autor_den']);
        $resena = $this->resena($autor);
        foreach (['spam', 'ofensivo'] as $m) {
            DenunciaResena::create(['user_id' => User::factory()->create()->id, 'tipo' => 'pelicula', 'resena_id' => $resena->id, 'motivo' => $m]);
        }
        $gestor = User::factory()->create(['role' => 'gestor']);

        $this->actingAs($gestor)->get(route('denuncias_index'))
            ->assertOk()->assertSee('Texto denunciable')->assertSee('2 denuncias')->assertSee('Spam o publicidad');

        $this->actingAs($gestor)->post(route('denuncias_descartar', ['pelicula', $resena->id]))->assertSessionHas('success');

        $this->assertSame(0, DenunciaResena::pendientes()->count());
        $this->assertDatabaseHas('resenas_peliculas', ['id' => $resena->id]);
        $this->assertDatabaseHas('registro_acciones', ['accion' => 'descartar_denuncia']);
        $this->actingAs($gestor)->get(route('denuncias_index'))->assertDontSee('Texto denunciable');
    }

    public function test_eliminar_la_resena_denunciada_borra_sus_denuncias_y_queda_en_el_registro(): void
    {
        $resena = $this->resena(User::factory()->create());
        DenunciaResena::create(['user_id' => User::factory()->create()->id, 'tipo' => 'pelicula', 'resena_id' => $resena->id, 'motivo' => 'ofensivo']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->delete(route('denuncias_eliminar', ['pelicula', $resena->id]))->assertSessionHas('success');

        $this->assertDatabaseMissing('resenas_peliculas', ['id' => $resena->id]);
        $this->assertDatabaseCount('denuncias_resenas', 0);
        $this->assertSame('eliminar_resena', RegistroAccion::latest('id')->first()->accion);
    }

    public function test_un_usuario_normal_no_ve_ni_gestiona_denuncias(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->get(route('denuncias_index'))->assertForbidden();
        $this->actingAs($usuario)->post(route('denuncias_descartar', ['pelicula', 1]))->assertForbidden();
        $this->actingAs($usuario)->delete(route('denuncias_eliminar', ['pelicula', 1]))->assertForbidden();
    }

    public function test_los_paneles_muestran_el_numero_de_denuncias_pendientes(): void
    {
        $resena = $this->resena(User::factory()->create());
        DenunciaResena::create(['user_id' => User::factory()->create()->id, 'tipo' => 'pelicula', 'resena_id' => $resena->id, 'motivo' => 'spam']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin_index'))->assertSee(route('denuncias_index'), false)->assertSee('1<span class="sr-only"> pendientes</span>', false);
        $this->actingAs(User::factory()->create(['role' => 'gestor']))->get(route('gestor_index'))->assertSee(route('denuncias_index'), false);
    }
}
