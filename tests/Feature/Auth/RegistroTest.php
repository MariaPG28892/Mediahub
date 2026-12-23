<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistroTest extends TestCase
{
    use RefreshDatabase;

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'name' => 'Nueva Persona',
            'nombre_usuario' => 'nueva',
            'email' => 'nueva@mediahub.test',
            'fecha_nacimiento' => '2000-05-01',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
        ];
    }

    private function registrar(array $cambios = [])
    {
        return $this->from(route('registro'))->post(route('validar_registro'), $this->datos($cambios));
    }

    public function test_la_pagina_de_registro_carga_con_todos_los_campos(): void
    {
        $this->get(route('registro'))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="nombre_usuario"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="fecha_nacimiento"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }


    public function test_cada_campo_del_registro_tiene_su_etiqueta_y_hay_un_unico_h1(): void
    {
        $html = $this->get(route('registro'))->assertOk()->getContent();

        foreach (['name', 'nombre_usuario', 'fecha_nacimiento', 'email', 'password', 'password_confirmation'] as $campo) {
            $this->assertStringContainsString('<label for="' . $campo . '">', $html, "Falta la etiqueta de $campo");
        }
        $this->assertSame(1, substr_count($html, '<h1'));
    }
    public function test_un_registro_correcto_guarda_todos_los_datos_y_cifra_la_contrasena(): void
    {
        $this->registrar()->assertRedirect(route('inicio'))->assertSessionHas('mensaje');

        $user = User::where('email', 'nueva@mediahub.test')->firstOrFail();
        $this->assertSame('Nueva Persona', $user->name);
        $this->assertSame('nueva', $user->nombre_usuario);
        $this->assertStringStartsWith('2000-05-01', (string) $user->fecha_nacimiento);
        $this->assertNotSame('secreta123', $user->password);
        $this->assertTrue(Hash::check('secreta123', $user->password));
        $this->assertFalse((bool) $user->bloqueado);
    }

    public function test_cada_campo_es_obligatorio(): void
    {
        foreach (['name', 'nombre_usuario', 'email', 'fecha_nacimiento', 'password'] as $campo) {
            $this->registrar([$campo => ''])->assertSessionHasErrors($campo);
        }

        $this->assertSame(0, User::count());
        $this->assertGuest();
    }

    public function test_el_email_debe_ser_valido(): void
    {
        $this->registrar(['email' => 'esto-no-es-un-email'])->assertSessionHasErrors('email');

        $this->assertSame(0, User::count());
    }

    public function test_no_se_puede_repetir_el_email_ni_el_nombre_de_usuario(): void
    {
        User::factory()->create(['email' => 'nueva@mediahub.test', 'nombre_usuario' => 'ocupado']);

        $this->registrar()->assertSessionHasErrors('email');
        $this->registrar(['email' => 'otra@mediahub.test', 'nombre_usuario' => 'ocupado'])
            ->assertSessionHasErrors('nombre_usuario');

        $this->assertSame(1, User::count());
    }

    public function test_la_contrasena_necesita_seis_caracteres_y_confirmacion(): void
    {
        $this->registrar(['password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors('password');
        $this->registrar(['password_confirmation' => 'distinta123'])
            ->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_la_fecha_de_nacimiento_debe_ser_pasada_y_valida(): void
    {
        $this->registrar(['fecha_nacimiento' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('fecha_nacimiento');
        $this->registrar(['fecha_nacimiento' => now()->toDateString()])
            ->assertSessionHasErrors('fecha_nacimiento');
        $this->registrar(['fecha_nacimiento' => 'no-es-fecha'])
            ->assertSessionHasErrors('fecha_nacimiento');

        $this->assertSame(0, User::count());
    }

    public function test_un_registro_con_errores_vuelve_al_formulario_conservando_los_datos(): void
    {
        $this->registrar(['password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertRedirect(route('registro'));

        $this->get(route('registro'))
            ->assertSee('value="Nueva Persona"', false)
            ->assertSee('value="nueva@mediahub.test"', false)
            ->assertDontSee('corta');
    }

    public function test_no_se_pueden_forzar_rol_ni_bloqueo_desde_el_formulario(): void
    {
        $this->registrar(['role' => 'admin', 'bloqueado' => 1, 'ultimo_login' => '2020-01-01']);

        $user = User::where('email', 'nueva@mediahub.test')->firstOrFail();
        $this->assertSame('usuario', $user->role);
        $this->assertFalse((bool) $user->bloqueado);
    }

    public function test_el_recien_registrado_puede_volver_a_entrar_con_su_contrasena(): void
    {
        $this->registrar();
        $this->post(route('cerrar_sesion'));
        $this->assertGuest();

        $this->post(route('iniciar_sesion'), ['email' => 'nueva@mediahub.test', 'password' => 'secreta123'])
            ->assertRedirect(route('inicio'));
        $this->assertAuthenticated();
    }
}
