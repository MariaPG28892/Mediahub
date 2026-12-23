<?php

namespace Tests\Feature;

use App\Models\Pelicula;
use App\Models\ResenaPelicula;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerfilPublicoTest extends TestCase
{
    use RefreshDatabase;

    private function conActividad(array $atributos = []): User
    {
        $u = User::factory()->create($atributos + ['nombre_usuario' => 'cinefila_x', 'frase' => 'Frase publica', 'email' => 'secreto@privado.test', 'telefono' => '600111222']);
        $peli = Pelicula::create(['tmdb_id' => 7, 'titulo' => 'Peli Favorita']);
        $u->peliculas()->attach($peli->id, ['estado' => 'favorito']);
        ResenaPelicula::create(['user_id' => $u->id, 'pelicula_id' => $peli->id, 'contenido' => 'Reseña visible', 'aprobada' => true]);
        $otra = Pelicula::create(['tmdb_id' => 8, 'titulo' => 'Otra']);
        ResenaPelicula::create(['user_id' => $u->id, 'pelicula_id' => $otra->id, 'contenido' => 'Reseña pendiente oculta', 'aprobada' => false]);

        return $u;
    }

    public function test_se_ve_el_perfil_publico_de_otro_sin_datos_privados(): void
    {
        $dueno = $this->conActividad();

        $this->actingAs(User::factory()->create())->get(route('perfil_publico', $dueno->id))
            ->assertOk()
            ->assertSee('cinefila_x')->assertSee('Frase publica')->assertSee('Peli Favorita')->assertSee('Reseña visible')
            ->assertDontSee('Reseña pendiente oculta')
            ->assertDontSee('secreto@privado.test')->assertDontSee('600111222');
    }

    public function test_un_perfil_privado_solo_muestra_la_cabecera(): void
    {
        $dueno = $this->conActividad(['perfil_publico' => false]);

        $this->actingAs(User::factory()->create())->get(route('perfil_publico', $dueno->id))
            ->assertOk()
            ->assertSee('cinefila_x')->assertSee('Este perfil es privado')
            ->assertDontSee('Frase publica')->assertDontSee('Peli Favorita')->assertDontSee('Reseña visible');
    }

    public function test_el_equipo_de_moderacion_puede_ver_un_perfil_privado(): void
    {
        $dueno = $this->conActividad(['perfil_publico' => false]);

        $this->actingAs(User::factory()->create(['role' => 'gestor']))->get(route('perfil_publico', $dueno->id))
            ->assertOk()->assertSee('Este perfil es privado')->assertSee('Peli Favorita');
    }

    public function test_el_propio_usuario_va_a_su_perfil_y_hay_que_estar_logueado(): void
    {
        $yo = User::factory()->create();

        $this->actingAs($yo)->get(route('perfil_publico', $yo->id))->assertRedirect(route('perfil_usuario'));
        $this->actingAs($yo)->get(route('perfil_publico', 99999))->assertNotFound();

        auth()->logout();
        $this->get(route('perfil_publico', $yo->id))->assertRedirect(route('login'));
    }

    public function test_se_cambia_la_privacidad_desde_editar_perfil_y_otros_guardados_no_la_tocan(): void
    {
        $u = User::factory()->create(['perfil_publico' => true]);
        $datos = ['name' => 'Nombre', 'email' => $u->email];

        $this->actingAs($u)->get(route('editar_perfil'))->assertSee('Perfil público');

        $this->actingAs($u)->put(route('actualizar_perfil'), $datos + ['perfil_publico' => '0']);
        $this->assertFalse($u->fresh()->perfil_publico);

        $this->actingAs($u)->put(route('actualizar_perfil'), $datos);
        $this->assertFalse($u->fresh()->perfil_publico);

        $this->actingAs($u)->put(route('actualizar_perfil'), $datos + ['perfil_publico' => '1']);
        $this->assertTrue($u->fresh()->perfil_publico);
    }
}
