<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Estructura accesible básica: landmarks, un solo h1, etiquetas enlazadas y nombres en los controles.
 */
class AccesibilidadTest extends TestCase
{
    use RefreshDatabase;

    private function paginaConLayout()
    {
        return $this->actingAs(User::factory()->create())->get(route('perfil_usuario'));
    }

    public function test_las_paginas_tienen_main_enlace_para_saltar_y_un_unico_h1(): void
    {
        $html = $this->paginaConLayout()->assertOk()
            ->assertSee('<main id="contenido"', false)
            ->assertSee('href="#contenido"', false)
            ->assertSee('aria-label="Principal"', false)
            ->getContent();

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
    }

    public function test_una_pagina_con_su_propio_h1_no_duplica_el_oculto(): void
    {
        $html = $this->get('/no-existe')->assertNotFound()->getContent();

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
    }

    public function test_los_enlaces_de_redes_del_pie_tienen_nombre(): void
    {
        $this->paginaConLayout()
            ->assertSee('aria-label="MediaHub en GitHub"', false)
            ->assertSee('aria-label="MediaHub en Instagram"', false);
    }

    public function test_cada_campo_del_registro_esta_enlazado_con_su_etiqueta(): void
    {
        $html = $this->get(route('registro'))->assertOk()->getContent();

        preg_match_all('/<label for="(\w+)"/', $html, $labels);
        $this->assertNotEmpty($labels[1]);
        foreach ($labels[1] as $campo) {
            $this->assertStringContainsString('id="' . $campo . '"', $html, "El campo $campo no tiene id");
        }
        $this->assertStringContainsString('<main class="login-wrapper"', $html);
        $this->assertStringContainsString('role="heading" aria-level="1"', $html);
    }

    public function test_los_campos_de_editar_perfil_tienen_etiqueta(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('editar_perfil'))->assertOk()->getContent();

        foreach (['foto', 'name', 'fecha_nacimiento', 'email', 'telefono', 'biografia'] as $campo) {
            $this->assertStringContainsString('<label for="' . $campo . '"', $html);
            $this->assertMatchesRegularExpression('/<(input|textarea)[^>]* id="' . $campo . '"/', $html);
        }
    }
}
