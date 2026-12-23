<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(array $atributos = []): User
    {
        return User::factory()->create($atributos + [
            'email' => 'maria@mediahub.test',
            'password' => bcrypt('correcta123'),
        ]);
    }

    private function intentar(string $password, string $email = 'maria@mediahub.test')
    {
        return $this->post(route('iniciar_sesion'), ['email' => $email, 'password' => $password]);
    }

    public function test_la_pagina_de_login_carga_sin_aviso_de_bloqueo(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('aviso-bloqueo');
    }

    public function test_entra_con_credenciales_correctas(): void
    {
        $user = $this->usuario();

        $this->intentar('correcta123')->assertRedirect(route('inicio'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->ultimo_login);
    }

    public function test_rechaza_una_contrasena_incorrecta(): void
    {
        $this->usuario();

        $this->intentar('mala')->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_un_usuario_bloqueado_por_un_admin_no_puede_entrar(): void
    {
        $this->usuario(['bloqueado' => true]);

        $this->intentar('correcta123')->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_se_bloquea_tras_cinco_intentos_fallidos_aunque_luego_acierte(): void
    {
        $this->usuario();

        for ($i = 1; $i <= 4; $i++) {
            $this->intentar('mala')->assertSessionMissing('login_bloqueado_hasta');
        }

        // El quinto fallo activa el bloqueo
        $this->intentar('mala')->assertSessionHas('login_bloqueado_hasta');

        // Con la contraseña correcta sigue sin dejar entrar durante la espera
        $this->intentar('correcta123')->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_la_pantalla_muestra_la_cuenta_atras_y_deshabilita_el_boton(): void
    {
        $this->usuario();
        for ($i = 0; $i < 5; $i++) {
            $this->intentar('mala');
        }

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('aviso-bloqueo', false)
            ->assertSee('data-segundos', false)
            ->assertSee('id="boton-entrar"', false)
            ->assertSee('disabled', false)
            ->assertSee('assets/js/pages/login/login.js', false);
    }

    public function test_el_formulario_de_login_tiene_etiquetas_visibles_y_un_unico_h1(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $this->assertStringContainsString('<label for="login-email">', $html);
        $this->assertStringContainsString('<label for="login-password">', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('id="ver-password"', $html);
    }

    public function test_pasado_un_minuto_se_puede_volver_a_intentar(): void
    {
        $user = $this->usuario();
        for ($i = 0; $i < 5; $i++) {
            $this->intentar('mala');
        }
        $this->intentar('correcta123');
        $this->assertGuest();

        $this->travel(61)->seconds();

        $this->intentar('correcta123')->assertRedirect(route('inicio'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_un_login_correcto_reinicia_el_contador_de_fallos(): void
    {
        $this->usuario();

        for ($i = 0; $i < 4; $i++) {
            $this->intentar('mala');
        }
        $this->intentar('correcta123')->assertRedirect(route('inicio'));
        $this->post(route('cerrar_sesion'));

        // Si no se hubiera reiniciado, el siguiente fallo ya sería el quinto
        $this->intentar('mala')->assertSessionMissing('login_bloqueado_hasta');
    }

    public function test_el_limite_es_por_email_y_no_afecta_a_otras_cuentas(): void
    {
        $this->usuario();
        $otro = $this->usuario(['email' => 'otro@mediahub.test', 'password' => bcrypt('otra12345')]);

        for ($i = 0; $i < 5; $i++) {
            $this->intentar('mala');
        }

        $this->intentar('otra12345', 'otro@mediahub.test')->assertRedirect(route('inicio'));
        $this->assertAuthenticatedAs($otro);
    }

    public function test_el_registro_crea_un_usuario_normal_y_lo_loguea(): void
    {
        $this->post(route('validar_registro'), [
            'name' => 'Nueva Persona',
            'nombre_usuario' => 'nueva',
            'email' => 'nueva@mediahub.test',
            'fecha_nacimiento' => '2000-05-01',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
        ])->assertRedirect(route('inicio'));

        $user = User::where('email', 'nueva@mediahub.test')->firstOrFail();
        $this->assertSame('usuario', $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_el_registro_no_permite_elegirse_el_rol(): void
    {
        $this->post(route('validar_registro'), [
            'name' => 'Listo',
            'nombre_usuario' => 'listo',
            'email' => 'listo@mediahub.test',
            'fecha_nacimiento' => '2000-05-01',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
            'role' => 'admin',
        ]);

        $this->assertSame('usuario', User::where('email', 'listo@mediahub.test')->value('role'));
    }

    public function test_cerrar_sesion_desloguea(): void
    {
        $this->actingAs($this->usuario());

        $this->post(route('cerrar_sesion'))->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
