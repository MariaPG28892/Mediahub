<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErroresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_error/{codigo}', fn ($codigo) => abort((int) $codigo, $codigo == 503 ? 'La API no responde' : ''));
    }

    public function test_cada_codigo_muestra_su_pagina_propia(): void
    {
        $esperado = [
            401 => 'Necesitas iniciar sesión',
            403 => 'Acceso denegado',
            404 => 'Página no encontrada',
            419 => 'La sesión ha caducado',
            429 => 'Demasiadas peticiones',
            500 => 'Algo ha fallado',
            503 => 'Servicio no disponible',
        ];

        foreach ($esperado as $codigo => $titulo) {
            $this->get("/_error/$codigo")->assertStatus($codigo)->assertSee($titulo);
        }
    }

    public function test_una_ruta_inexistente_da_el_404_de_la_web(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/esto-no-existe')
            ->assertNotFound()
            ->assertSee('Página no encontrada')
            ->assertSee('Volver al inicio');
    }

    public function test_un_invitado_ve_el_error_sin_barra_de_usuario_y_con_enlace_al_login(): void
    {
        $this->get('/esto-no-existe')
            ->assertNotFound()
            ->assertSee('Ir al login')
            ->assertDontSee('Cerrar sesión')
            ->assertSee(route('login'));
    }

    public function test_un_usuario_ve_la_barra_y_el_enlace_al_inicio(): void
    {
        $this->actingAs(User::factory()->create())->get('/_error/404')
            ->assertSee('Cerrar sesión')
            ->assertSee(route('inicio'));
    }

    public function test_el_403_de_un_rol_insuficiente_usa_la_pagina_propia(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'usuario']))
            ->get(route('admin_index'))
            ->assertForbidden()
            ->assertSee('No tienes permisos para ver esta página.');
    }

    public function test_el_503_muestra_el_mensaje_concreto_y_boton_de_reintentar(): void
    {
        $this->get('/_error/503')
            ->assertStatus(503)
            ->assertSee('La API no responde')
            ->assertSee('Reintentar');
    }

    public function test_la_pagina_500_no_depende_del_layout_ni_expone_detalles(): void
    {
        $this->get('/_error/500')
            ->assertStatus(500)
            ->assertDontSee('Cerrar sesión')
            ->assertDontSee('Stack trace');
    }
}
