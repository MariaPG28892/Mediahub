<?php

namespace Tests\Feature;

use App\Models\EpisodioVisto;
use App\Models\Genero;
use App\Models\Pelicula;
use App\Models\Serie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Cabecera del perfil (frase, miembro desde, género favorito), cambio de contraseña y exportación de datos.
 */
class PerfilMejorasTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(array $extra = []): User
    {
        return User::factory()->create(['role' => 'usuario'] + $extra);
    }

    public function test_la_cabecera_muestra_la_frase_y_desde_cuando_es_miembro(): void
    {
        $u = $this->usuario(['frase' => 'Cine de domingo']);
        $u->forceFill(['created_at' => '2025-03-10 10:00:00'])->save();

        $this->actingAs($u)->get(route('perfil_usuario'))->assertOk()
            ->assertSee('Cine de domingo')->assertSee('Miembro desde marzo de 2025');
    }

    public function test_sin_frase_no_se_pinta_el_hueco(): void
    {
        $this->actingAs($this->usuario())->get(route('perfil_usuario'))->assertOk()->assertDontSee('perfil-frase');
    }

    public function test_el_genero_favorito_es_el_mas_repetido_entre_lo_visto(): void
    {
        $u = $this->usuario();
        $terror = Genero::create(['id' => 10, 'nombre' => 'Terror']);
        $drama = Genero::create(['id' => 11, 'nombre' => 'Drama']);
        foreach ([[1, [$terror], 'vista'], [2, [$terror, $drama], 'favorito'], [3, [$terror], 'vista'], [4, [$drama], 'pendiente'], [5, [$drama], 'pendiente']] as [$id, $generos, $estado]) {
            $p = Pelicula::create(['tmdb_id' => $id, 'titulo' => "P{$id}", 'poster' => '/p.jpg']);
            $p->generos()->attach(collect($generos)->pluck('id'));
            $u->peliculas()->attach($p->id, ['estado' => $estado]);
        }

        // Terror 3 vistas/favoritas frente a Drama 1: las dos pendientes de Drama no cuentan
        $this->actingAs($u)->get(route('perfil_usuario'))->assertOk()->assertSee('Género favorito: <strong>Terror</strong>', false);
    }

    public function test_sin_titulos_vistos_no_hay_genero_favorito(): void
    {
        $this->actingAs($this->usuario())->get(route('perfil_usuario'))->assertOk()->assertDontSee('Género favorito');
    }

    public function test_se_puede_guardar_la_frase_y_tiene_limite(): void
    {
        $u = $this->usuario();
        $datos = ['name' => 'Ana', 'email' => $u->email];

        $this->actingAs($u)->put(route('actualizar_perfil'), $datos + ['frase' => 'Mi frase'])->assertRedirect(route('editar_perfil'));
        $this->assertSame('Mi frase', $u->fresh()->frase);

        $this->actingAs($u)->put(route('actualizar_perfil'), $datos + ['frase' => str_repeat('a', 101)])->assertSessionHasErrors('frase');
        $this->assertSame('Mi frase', $u->fresh()->frase);
    }

    public function test_cambiar_la_contrasena_pide_la_actual_y_confirmacion(): void
    {
        $u = $this->usuario(['password' => 'clave-vieja']);

        $this->actingAs($u)->put(route('cambiar_contrasena'), ['password_actual' => 'mal', 'password' => 'nueva123', 'password_confirmation' => 'nueva123'])
            ->assertSessionHasErrors('password_actual');
        $this->actingAs($u)->put(route('cambiar_contrasena'), ['password_actual' => 'clave-vieja', 'password' => 'nueva123', 'password_confirmation' => 'otra'])
            ->assertSessionHasErrors('password');
        $this->actingAs($u)->put(route('cambiar_contrasena'), ['password_actual' => 'clave-vieja', 'password' => 'abc', 'password_confirmation' => 'abc'])
            ->assertSessionHasErrors('password');
        $this->actingAs($u)->put(route('cambiar_contrasena'), ['password_actual' => 'clave-vieja', 'password' => 'clave-vieja', 'password_confirmation' => 'clave-vieja'])
            ->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('clave-vieja', $u->fresh()->password));
    }

    public function test_la_contrasena_se_cambia_y_se_guarda_cifrada(): void
    {
        $u = $this->usuario(['password' => 'clave-vieja']);

        $this->actingAs($u)->put(route('cambiar_contrasena'), ['password_actual' => 'clave-vieja', 'password' => 'nueva123', 'password_confirmation' => 'nueva123'])
            ->assertRedirect(route('editar_perfil'))->assertSessionHas('success');

        $nuevo = $u->fresh()->password;
        $this->assertNotSame('nueva123', $nuevo);
        $this->assertTrue(Hash::check('nueva123', $nuevo));
    }

    public function test_cambiar_contrasena_y_exportar_piden_login(): void
    {
        $this->put(route('cambiar_contrasena'), [])->assertRedirect(route('login'));
        $this->get(route('exportar_datos'))->assertRedirect(route('login'));
    }

    public function test_la_pagina_de_editar_tiene_la_frase_y_el_formulario_de_contrasena(): void
    {
        $this->actingAs($this->usuario())->get(route('editar_perfil'))->assertOk()
            ->assertSee('name="frase"', false)->assertSee('name="password_actual"', false);
    }

    public function test_editar_perfil_ofrece_descargar_los_datos_y_eliminar_la_cuenta(): void
    {
        $this->actingAs($this->usuario())->get(route('editar_perfil'))->assertOk()
            ->assertSee('href="' . route('exportar_datos') . '"', false)->assertSee('Descargar mis datos')
            ->assertSee('action="' . route('perfil_eliminar') . '"', false);
    }

    public function test_la_exportacion_es_un_json_con_los_datos_del_usuario_y_nada_de_otros(): void
    {
        $u = $this->usuario(['frase' => 'Hola']);
        $otro = $this->usuario();
        $p = Pelicula::create(['tmdb_id' => 5, 'titulo' => 'Peli Mia', 'poster' => '/p.jpg']);
        $ajena = Pelicula::create(['tmdb_id' => 6, 'titulo' => 'Peli Ajena', 'poster' => '/p.jpg']);
        $u->peliculas()->attach($p->id, ['estado' => 'vista', 'puntuacion' => 4]);
        $otro->peliculas()->attach($ajena->id, ['estado' => 'vista']);
        $s = Serie::create(['tmdb_id' => 7, 'titulo' => 'Serie Mia', 'poster' => '/s.jpg']);
        EpisodioVisto::create(['user_id' => $u->id, 'serie_id' => $s->id, 'temporada' => 1, 'episodio' => 2]);
        $u->listas()->create(['nombre' => 'Favoritas del año', 'tipo' => 'pelicula']);

        $respuesta = $this->actingAs($u)->get(route('exportar_datos'));
        $respuesta->assertOk()->assertHeader('content-disposition');
        $this->assertStringContainsString('.json', $respuesta->headers->get('content-disposition'));

        $datos = json_decode($respuesta->streamedContent(), true);
        $this->assertSame($u->email, $datos['perfil']['email']);
        $this->assertSame('Hola', $datos['perfil']['frase']);
        $this->assertSame('Peli Mia', $datos['peliculas'][0]['titulo']);
        $this->assertSame(4, $datos['peliculas'][0]['puntuacion']);
        $this->assertCount(1, $datos['peliculas']);
        $this->assertSame('Favoritas del año', $datos['listas'][0]['nombre']);
        $this->assertSame(['serie' => 'Serie Mia', 'temporada' => 1, 'episodio' => 2], $datos['episodios_vistos'][0]);
        // nunca va la contraseña ni los datos de otros
        $this->assertStringNotContainsString('password', json_encode($datos));
        $this->assertStringNotContainsString('Peli Ajena', json_encode($datos));
    }

    public function test_el_perfil_muestra_para_ti_con_titulos_de_tus_generos_y_sin_lo_ya_visto(): void
    {
        $u = $this->usuario();
        $drama = Genero::create(['nombre' => 'Drama']);
        $terror = Genero::create(['nombre' => 'Terror']);

        $vista = Pelicula::create(['tmdb_id' => 1, 'titulo' => 'Peli Vista']);
        $vista->generos()->attach($drama->id);
        $u->peliculas()->attach($vista->id, ['estado' => 'vista']);
        $nueva = Pelicula::create(['tmdb_id' => 2, 'titulo' => 'Peli Drama Nueva']);
        $nueva->generos()->attach($drama->id);
        $otra = Pelicula::create(['tmdb_id' => 3, 'titulo' => 'Peli Terror']);
        $otra->generos()->attach($terror->id);

        $this->actingAs($u)->get(route('perfil_usuario'))->assertOk()
            ->assertSee('Para ti')->assertSee('Peli Drama Nueva')
            ->assertDontSee('Peli Terror')->assertDontSee('para-ti-nombre">Peli Vista', false)
            ->assertSee('href="' . route('recomendaciones') . '"', false);
    }

    public function test_sin_historial_el_perfil_no_muestra_para_ti(): void
    {
        $this->actingAs($this->usuario())->get(route('perfil_usuario'))->assertOk()->assertDontSee('Para ti');
    }
}
