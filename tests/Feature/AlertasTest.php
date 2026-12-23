<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertasTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_aviso_se_muestra_una_sola_vez(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $html = $this->actingAs($admin)
            ->withSession(['success' => 'Aviso de prueba'])
            ->get(route('admin_usuarios'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Aviso de prueba'));
    }

    public function test_los_errores_se_anuncian_como_alerta_y_se_pueden_cerrar(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->withSession(['error' => 'Algo ha fallado', 'success' => 'Todo bien'])
            ->get(route('admin_usuarios'))
            ->assertSee('role="alert"', false)
            ->assertSee('role="status"', false)
            ->assertSee('aria-label="Cerrar aviso"', false)
            ->assertSee('assets/js/layouts/mensajes.js', false);
    }

    public function test_sin_avisos_no_se_pinta_nada_ni_se_carga_el_script(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin_usuarios'))
            ->assertDontSee('alert-neon-contenedor', false)
            ->assertDontSee('mensajes.js', false);
    }
}
