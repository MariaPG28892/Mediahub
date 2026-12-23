<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    // Se ejecuta el seeder directamente (db:seed pide confirmación en producción) y sin la protección
    // de campos asignables, igual que hace el comando db:seed
    private function ejecutar(string $seeder): void
    {
        Model::unguarded(fn () => $this->app->make($seeder)->run());
    }

    private function enEntorno(string $entorno): void
    {
        $this->app['env'] = $entorno;
    }

    public function test_en_local_crea_admin_y_gestor_con_la_contrasena_de_pruebas(): void
    {
        $this->enEntorno('local');

        $this->ejecutar(UserSeeder::class);

        $admin = User::where('email', 'admin@mediahub.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('123456', $admin->password));
        $this->assertSame('gestor', User::where('email', 'gestor@mediahub.com')->value('role'));
    }

    public function test_en_produccion_sin_contrasenas_no_crea_ningun_usuario(): void
    {
        $this->enEntorno('production');
        config(['app.seed_passwords.admin' => null, 'app.seed_passwords.gestor' => null]);

        $this->ejecutar(UserSeeder::class);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_en_produccion_usa_la_contrasena_del_env_y_no_la_de_pruebas(): void
    {
        $this->enEntorno('production');
        config(['app.seed_passwords.admin' => 'Una-clave-larga-1', 'app.seed_passwords.gestor' => null]);

        $this->ejecutar(UserSeeder::class);

        $admin = User::where('email', 'admin@mediahub.com')->firstOrFail();
        $this->assertTrue(Hash::check('Una-clave-larga-1', $admin->password));
        $this->assertFalse(Hash::check('123456', $admin->password));
        // Al gestor no se le ha puesto contraseña, así que no se crea
        $this->assertDatabaseMissing('users', ['email' => 'gestor@mediahub.com']);
    }

    public function test_ejecutarlo_dos_veces_no_duplica_usuarios(): void
    {
        $this->enEntorno('local');

        $this->ejecutar(UserSeeder::class);
        $this->ejecutar(UserSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@mediahub.com')->count());
    }

    public function test_el_usuario_de_pruebas_solo_se_crea_en_local(): void
    {
        $this->enEntorno('production');
        config(['app.seed_passwords.admin' => 'Una-clave-larga-1', 'app.seed_passwords.gestor' => 'Otra-clave-larga-2']);
        $this->ejecutar(DatabaseSeeder::class);
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);

        $this->enEntorno('local');
        $this->ejecutar(DatabaseSeeder::class);
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    }
}
