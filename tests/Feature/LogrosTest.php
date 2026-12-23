<?php

namespace Tests\Feature;

use App\Models\Pelicula;
use App\Models\Serie;
use App\Models\User;
use App\Services\LogrosUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Meta anual de películas y logros del perfil.
 */
class LogrosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(array $extra = []): User
    {
        return User::factory()->create(['role' => 'usuario'] + $extra);
    }

    private function verPeliculas(User $u, int $n, string $estado = 'vista', $fecha = null): void
    {
        foreach (range(1, $n) as $i) {
            $p = Pelicula::create(['tmdb_id' => random_int(1000, 9999999), 'titulo' => "Peli {$i}", 'poster' => '/p.jpg']);
            $u->peliculas()->attach($p->id, ['estado' => $estado, 'created_at' => $fecha ?? now(), 'updated_at' => $fecha ?? now()]);
        }
    }

    public function test_se_guarda_y_se_quita_la_meta(): void
    {
        $u = $this->usuario();

        $this->actingAs($u)->put(route('guardar_meta'), ['meta_peliculas' => 40])->assertRedirect(route('perfil_usuario'));
        $this->assertSame(40, $u->fresh()->meta_peliculas);

        $this->actingAs($u)->put(route('guardar_meta'), ['meta_peliculas' => ''])->assertRedirect(route('perfil_usuario'));
        $this->assertNull($u->fresh()->meta_peliculas);
    }

    public function test_la_meta_rechaza_valores_invalidos_y_pide_login(): void
    {
        $u = $this->usuario();

        foreach (['0', '-3', '1001', 'abc', '2.5'] as $valor) {
            $this->actingAs($u)->from(route('perfil_usuario'))->put(route('guardar_meta'), ['meta_peliculas' => $valor])->assertSessionHasErrors('meta_peliculas');
        }
        $this->assertNull($u->fresh()->meta_peliculas);

        auth()->logout();
        $this->put(route('guardar_meta'), ['meta_peliculas' => 5])->assertRedirect(route('login'));
    }

    public function test_el_progreso_cuenta_solo_las_vistas_de_este_anio(): void
    {
        $u = $this->usuario(['meta_peliculas' => 10]);
        $this->verPeliculas($u, 3, 'vista');
        $this->verPeliculas($u, 1, 'favorito');
        $this->verPeliculas($u, 2, 'pendiente');
        $this->verPeliculas($u, 4, 'vista', now()->subYear());

        $meta = app(LogrosUsuario::class)->meta($u);

        $this->assertSame(4, $meta['vistas']);
        $this->assertSame(10, $meta['meta']);
        $this->assertSame(40, $meta['porcentaje']);
        $this->assertFalse($meta['cumplida']);
        $this->assertSame(6, $meta['restantes']);
    }

    public function test_sin_meta_no_hay_estado_de_meta_y_el_perfil_invita_a_ponerla(): void
    {
        $u = $this->usuario();
        $this->assertNull(app(LogrosUsuario::class)->meta($u));

        $this->actingAs($u)->get(route('perfil_usuario'))->assertOk()
            ->assertSee('Aún no te has marcado ninguna meta')->assertSee('name="meta_peliculas"', false);
    }

    public function test_el_perfil_pinta_la_meta_y_marca_cumplida_al_llegar(): void
    {
        $u = $this->usuario(['meta_peliculas' => 2]);
        $this->verPeliculas($u, 1);
        $this->actingAs($u)->get(route('perfil_usuario'))->assertOk()
            ->assertSee('1</strong> de 2 películas', false)->assertDontSee('¡Meta cumplida!');

        $this->verPeliculas($u, 2);
        $this->actingAs($u)->get(route('perfil_usuario'))->assertOk()->assertSee('¡Meta cumplida!');
        $this->assertTrue(collect(app(LogrosUsuario::class)->logros($u->fresh()))->firstWhere('clave', 'meta')['conseguido']);
    }

    public function test_los_logros_se_desbloquean_con_la_actividad(): void
    {
        $u = $this->usuario();
        $logros = fn () => collect(app(LogrosUsuario::class)->logros($u))->keyBy('clave');

        $this->assertFalse($logros()['primero']['conseguido']);
        $this->assertSame(0, $logros()['cine10']['actual']);

        $this->verPeliculas($u, 10);
        $l = $logros();
        $this->assertTrue($l['primero']['conseguido']);
        $this->assertTrue($l['cine10']['conseguido']);
        $this->assertFalse($l['cine50']['conseguido']);
        $this->assertSame(10, $l['cine10']['actual']);

        $u->listas()->create(['nombre' => 'Mi lista', 'tipo' => 'pelicula']);
        $this->assertTrue($logros()['lista1']['conseguido']);
    }

    public function test_el_progreso_de_un_logro_no_supera_su_objetivo_y_no_mezcla_usuarios(): void
    {
        $u = $this->usuario();
        $otro = $this->usuario();
        $this->verPeliculas($u, 12);
        $this->verPeliculas($otro, 50);

        $l = collect(app(LogrosUsuario::class)->logros($u))->keyBy('clave');
        $this->assertSame(10, $l['cine10']['actual']);
        $this->assertFalse($l['cine50']['conseguido']);
    }

    public function test_la_cabecera_del_perfil_enlaza_a_los_logros_con_su_contador(): void
    {
        $u = $this->usuario();
        $this->verPeliculas($u, 10);
        $todos = app(LogrosUsuario::class)->logros($u);
        $hechos = collect($todos)->where('conseguido', true)->count();

        $this->actingAs($u)->get(route('perfil_usuario'))->assertOk()
            ->assertSee('href="' . route('logros_perfil') . '"', false)
            ->assertSee('<strong>' . $hechos . '/' . count($todos) . '</strong> logros', false)
            ->assertDontSee('Bloqueado');
    }

    public function test_la_pagina_de_logros_solo_describe_los_descubiertos_y_deja_los_demas_en_silueta(): void
    {
        $u = $this->usuario();
        $this->verPeliculas($u, 10);

        $this->actingAs($u)->get(route('logros_perfil'))->assertOk()
            ->assertSee('Descubiertos')->assertSee('Cinéfilo')->assertSee('Ve 10 películas')
            ->assertSee('Por descubrir')->assertSee('Logro por descubrir')
            // lo que falta no revela ni título ni descripción ni progreso
            ->assertDontSee('Maratón de cine')->assertDontSee('Ve 50 películas')->assertDontSee('Seriéfilo')
            ->assertDontSee('Bloqueado')->assertDontSee('/50');
    }

    public function test_la_pagina_de_logros_pide_login(): void
    {
        $this->get(route('logros_perfil'))->assertRedirect(route('login'));
    }
}
