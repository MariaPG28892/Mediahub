<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    private function como(string $rol): User
    {
        $user = User::factory()->create(['role' => $rol]);
        $this->actingAs($user);

        return $user;
    }

    // ---------- Acceso a las zonas según el rol ----------

    public function test_un_invitado_es_enviado_al_login_en_las_zonas_privadas(): void
    {
        $this->get(route('inicio'))->assertRedirect(route('login'));
        $this->get(route('perfil_usuario'))->assertRedirect(route('login'));
    }

    public function test_un_invitado_no_entra_en_admin_ni_en_gestor(): void
    {
        $this->get(route('admin_index'))->assertStatus(401);
        $this->get(route('gestor_index'))->assertStatus(401);
    }

    public function test_un_usuario_normal_no_entra_en_admin_ni_en_gestor(): void
    {
        $this->como('usuario');

        $this->get(route('admin_index'))->assertForbidden();
        $this->get(route('admin_usuarios'))->assertForbidden();
        $this->get(route('gestor_index'))->assertForbidden();
        $this->get(route('gestor_usuarios'))->assertForbidden();
        $this->get(route('contenido_oculto'))->assertForbidden();
    }

    public function test_un_gestor_entra_en_gestor_pero_no_en_admin(): void
    {
        $this->como('gestor');

        $this->get(route('gestor_index'))->assertOk();
        $this->get(route('gestor_usuarios'))->assertOk();
        $this->get(route('admin_index'))->assertForbidden();
        $this->get(route('admin_usuarios'))->assertForbidden();
    }

    public function test_un_admin_entra_en_admin(): void
    {
        $this->como('admin');

        $this->get(route('admin_index'))->assertOk();
        $this->get(route('admin_usuarios'))->assertOk();
        $this->get(route('admin_index_data_table'))->assertOk();
    }

    public function test_un_admin_tambien_puede_gestionar_contenido_oculto(): void
    {
        $this->como('admin');

        $this->get(route('contenido_oculto'))->assertOk();
    }

    // ---------- Acciones del administrador ----------

    public function test_el_admin_puede_bloquear_y_desbloquear_a_un_usuario(): void
    {
        $this->como('admin');
        $objetivo = User::factory()->create(['role' => 'usuario']);

        $this->post(route('admin_bloquear', $objetivo->id))->assertSessionHas('success');
        $this->assertTrue((bool) $objetivo->fresh()->bloqueado);

        $this->post(route('admin_desbloquear', $objetivo->id))->assertSessionHas('success');
        $this->assertFalse((bool) $objetivo->fresh()->bloqueado);
    }

    public function test_no_se_puede_bloquear_ni_eliminar_a_un_admin(): void
    {
        $this->como('admin');
        $otroAdmin = User::factory()->create(['role' => 'admin']);

        $this->post(route('admin_bloquear', $otroAdmin->id))->assertSessionHas('error');
        $this->delete(route('admin_eliminar', $otroAdmin->id))->assertSessionHas('error');

        $this->assertFalse((bool) $otroAdmin->fresh()->bloqueado);
        $this->assertDatabaseHas('users', ['id' => $otroAdmin->id]);
    }

    public function test_el_admin_puede_eliminar_a_un_usuario_normal(): void
    {
        $this->como('admin');
        $objetivo = User::factory()->create(['role' => 'usuario']);

        $this->delete(route('admin_eliminar', $objetivo->id))->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $objetivo->id]);
    }

    public function test_el_admin_puede_cambiar_el_rol_pero_no_degradar_a_otro_admin(): void
    {
        $this->como('admin');
        $usuario = User::factory()->create(['role' => 'usuario']);
        $otroAdmin = User::factory()->create(['role' => 'admin']);

        $this->post(route('admin_cambiar_rol', $usuario->id), ['role' => 'gestor']);
        $this->assertSame('gestor', $usuario->fresh()->role);

        $this->post(route('admin_cambiar_rol', $otroAdmin->id), ['role' => 'usuario'])
            ->assertSessionHas('error');
        $this->assertSame('admin', $otroAdmin->fresh()->role);
    }

    public function test_un_usuario_normal_no_puede_ejecutar_acciones_de_admin(): void
    {
        $this->como('usuario');
        $objetivo = User::factory()->create(['role' => 'usuario']);

        $this->post(route('admin_bloquear', $objetivo->id))->assertForbidden();
        $this->delete(route('admin_eliminar', $objetivo->id))->assertForbidden();
        $this->post(route('admin_cambiar_rol', $objetivo->id), ['role' => 'admin'])->assertForbidden();

        $this->assertFalse((bool) $objetivo->fresh()->bloqueado);
        $this->assertSame('usuario', $objetivo->fresh()->role);
    }

    // ---------- Acciones del gestor ----------

    public function test_el_gestor_puede_bloquear_a_un_usuario_pero_no_a_un_admin(): void
    {
        $this->como('gestor');
        $usuario = User::factory()->create(['role' => 'usuario']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post(route('gestor_bloquear_usuario', $usuario->id))->assertSessionHas('success');
        $this->post(route('gestor_bloquear_usuario', $admin->id))->assertSessionHas('error');

        $this->assertTrue((bool) $usuario->fresh()->bloqueado);
        $this->assertFalse((bool) $admin->fresh()->bloqueado);
    }

    public function test_un_usuario_normal_no_puede_bloquear_desde_las_rutas_del_gestor(): void
    {
        $this->como('usuario');
        $objetivo = User::factory()->create(['role' => 'usuario']);

        $this->post(route('gestor_bloquear_usuario', $objetivo->id))->assertForbidden();

        $this->assertFalse((bool) $objetivo->fresh()->bloqueado);
    }

    public function test_el_admin_no_puede_poner_un_rol_inventado(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $usuario = User::factory()->create(['role' => 'usuario']);

        foreach (['superadmin', '', 'ADMIN '] as $rol) {
            $this->post(route('admin_cambiar_rol', $usuario->id), ['role' => $rol])
                ->assertSessionHasErrors('role');
        }

        $this->post(route('admin_cambiar_rol', $usuario->id), [])->assertSessionHasErrors('role');

        $this->assertSame('usuario', $usuario->fresh()->role);
    }
}
