<?php

namespace Tests\Feature;

use App\Models\Lista;
use App\Models\Pelicula;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListasPublicasTest extends TestCase
{
    use RefreshDatabase;

    private function dueno(): User
    {
        $u = User::factory()->create(['nombre_usuario' => 'listero']);
        $peli = Pelicula::create(['tmdb_id' => 11, 'titulo' => 'Peli de lista']);
        foreach (['Lista abierta' => true, 'Lista secreta' => false] as $nombre => $publica) {
            $l = Lista::create(['user_id' => $u->id, 'nombre' => $nombre, 'tipo' => 'pelicula', 'publica' => $publica]);
            $l->peliculas()->attach($peli->id);
        }

        return $u;
    }

    public function test_las_listas_son_privadas_por_defecto(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('crear_lista'), ['nombre' => 'Nueva', 'tipo' => 'pelicula']);

        $this->assertFalse(Lista::where('nombre', 'Nueva')->first()->publica);
    }

    public function test_un_seguidor_ve_las_publicas_y_nunca_las_privadas(): void
    {
        $dueno = $this->dueno();
        $yo = User::factory()->create();
        $yo->siguiendo()->attach($dueno->id);

        $this->actingAs($yo)->get(route('perfil_publico', $dueno->id))
            ->assertOk()->assertSee('Lista abierta')->assertSee('Peli de lista')
            ->assertDontSee('Lista secreta');
    }

    public function test_quien_no_sigue_no_ve_listas_pero_se_le_invita_a_seguir(): void
    {
        $dueno = $this->dueno();

        $this->actingAs(User::factory()->create())->get(route('perfil_publico', $dueno->id))
            ->assertOk()->assertDontSee('Lista abierta')->assertDontSee('Lista secreta')->assertSee('Síguele para verlas');
    }

    public function test_un_perfil_privado_no_enseña_listas_ni_a_seguidores(): void
    {
        $dueno = $this->dueno();
        $dueno->update(['perfil_publico' => false]);
        $yo = User::factory()->create();
        $yo->siguiendo()->attach($dueno->id);

        $this->actingAs($yo)->get(route('perfil_publico', $dueno->id))
            ->assertOk()->assertDontSee('Lista abierta');
    }

    public function test_solo_el_dueno_cambia_la_visibilidad(): void
    {
        $dueno = $this->dueno();
        $lista = Lista::where('nombre', 'Lista secreta')->first();

        $this->actingAs(User::factory()->create())->patch(route('lista_visibilidad', $lista->id))->assertNotFound();
        $this->assertFalse($lista->fresh()->publica);

        $this->actingAs($dueno)->patch(route('lista_visibilidad', $lista->id))->assertRedirect();
        $this->assertTrue($lista->fresh()->publica);

        $this->actingAs($dueno)->patch(route('lista_visibilidad', $lista->id));
        $this->assertFalse($lista->fresh()->publica);
    }

    public function test_la_pantalla_de_listas_muestra_el_estado_y_el_boton(): void
    {
        $dueno = $this->dueno();
        $abierta = Lista::where('nombre', 'Lista abierta')->first();

        $this->actingAs($dueno)->get(route('lista_index', ['tipo' => $abierta->id]))
            ->assertOk()->assertSee('Pública: la ven quienes te siguen')->assertSee('Hacerla privada');
    }
}
