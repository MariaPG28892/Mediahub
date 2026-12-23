<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeguidoresTest extends TestCase
{
    use RefreshDatabase;

    public function test_se_puede_seguir_y_dejar_de_seguir(): void
    {
        $yo = User::factory()->create();
        $otro = User::factory()->create(['nombre_usuario' => 'otra_persona']);

        $this->actingAs($yo)->post(route('seguir_usuario', $otro->id))->assertRedirect();
        $this->assertTrue($yo->siguiendo()->where('users.id', $otro->id)->exists());
        $this->assertEquals(1, $otro->seguidores()->count());

        // Repetir no duplica
        $this->actingAs($yo)->post(route('seguir_usuario', $otro->id));
        $this->assertEquals(1, $otro->seguidores()->count());

        $this->actingAs($yo)->delete(route('dejar_seguir_usuario', $otro->id))->assertRedirect();
        $this->assertEquals(0, $otro->seguidores()->count());
    }

    public function test_no_puedes_seguirte_a_ti_mismo_ni_sin_sesion(): void
    {
        $yo = User::factory()->create();

        $this->actingAs($yo)->post(route('seguir_usuario', $yo->id));
        $this->assertEquals(0, $yo->siguiendo()->count());

        auth()->logout();
        $this->post(route('seguir_usuario', $yo->id))->assertRedirect(route('login'));
    }

    public function test_el_perfil_publico_muestra_boton_y_contadores(): void
    {
        $yo = User::factory()->create();
        $otro = User::factory()->create(['nombre_usuario' => 'otra_persona']);

        $this->actingAs($yo)->get(route('perfil_publico', $otro->id))
            ->assertOk()->assertSee('Seguir a otra_persona')->assertSee('0</strong> seguidores', false);

        $yo->siguiendo()->attach($otro->id);

        $this->actingAs($yo)->get(route('perfil_publico', $otro->id))
            ->assertSee('Dejar de seguir a otra_persona')->assertSee('1</strong> seguidor', false);
    }

    public function test_la_busqueda_filtra_y_oculta_privados_bloqueados_y_a_uno_mismo(): void
    {
        $yo = User::factory()->create(['nombre_usuario' => 'busco_yo']);
        User::factory()->create(['nombre_usuario' => 'pelicula_fan']);
        User::factory()->create(['nombre_usuario' => 'pelicula_secreta', 'perfil_publico' => false]);
        User::factory()->create(['nombre_usuario' => 'pelicula_bloqueada', 'bloqueado' => true]);
        User::factory()->create(['nombre_usuario' => 'otro_distinto']);

        $this->actingAs($yo)->get(route('usuarios_buscar', ['q' => 'pelicula']))
            ->assertOk()->assertSee('pelicula_fan')
            ->assertDontSee('pelicula_secreta')->assertDontSee('pelicula_bloqueada')->assertDontSee('otro_distinto');

        $this->actingAs($yo)->get(route('usuarios_buscar'))->assertDontSee('busco_yo</strong>', false);

        $this->actingAs($yo)->get(route('usuarios_buscar', ['q' => 'zzzz']))->assertSee('No se ha encontrado ningún usuario');
    }

    public function test_moderacion_ve_privados_en_la_busqueda_y_no_el_email(): void
    {
        $gestor = User::factory()->create(['role' => 'gestor']);
        User::factory()->create(['nombre_usuario' => 'pelicula_secreta', 'perfil_publico' => false, 'email' => 'oculto@privado.test']);

        $this->actingAs($gestor)->get(route('usuarios_buscar', ['q' => 'secreta']))
            ->assertSee('pelicula_secreta')->assertSee('Privado')->assertDontSee('oculto@privado.test');
    }

    public function test_listas_de_siguiendo_y_seguidores(): void
    {
        $yo = User::factory()->create();
        $a = User::factory()->create(['nombre_usuario' => 'a_quien_sigo']);
        $b = User::factory()->create(['nombre_usuario' => 'quien_me_sigue']);
        $yo->siguiendo()->attach($a->id);
        $b->siguiendo()->attach($yo->id);

        $this->actingAs($yo)->get(route('usuarios_buscar', ['vista' => 'siguiendo']))
            ->assertSee('a_quien_sigo')->assertDontSee('quien_me_sigue');
        $this->actingAs($yo)->get(route('usuarios_buscar', ['vista' => 'seguidores']))
            ->assertSee('quien_me_sigue')->assertDontSee('a_quien_sigo');
    }

    public function test_los_comodines_de_la_busqueda_se_escapan(): void
    {
        $yo = User::factory()->create();
        User::factory()->create(['nombre_usuario' => 'abc']);

        $this->actingAs($yo)->get(route('usuarios_buscar', ['q' => '%']))->assertSee('No se ha encontrado ningún usuario');
    }
}
