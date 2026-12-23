<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    // Contraseña de pruebas: SOLO se usa en entorno local o de tests
    private const PASSWORD_PRUEBAS = '123456';

    /**
     * Run the database seeds.
     *
     * En local crea el admin y el gestor con la contraseña de pruebas.
     * En cualquier otro entorno solo los crea si defines su contraseña en el .env
     * (SEED_ADMIN_PASSWORD y SEED_GESTOR_PASSWORD); si no, los salta.
     */
    public function run(): void
    {
        $usuarios = [
            [
                'clave' => 'admin',
                'email' => 'admin@mediahub.com',
                'name' => 'Admin MediaHub',
                'nombre_usuario' => 'admin',
                'fecha_nacimiento' => '1990-01-01',
                'role' => 'admin',
            ],
            [
                'clave' => 'gestor',
                'email' => 'gestor@mediahub.com',
                'name' => 'Gestor MediaHub',
                'nombre_usuario' => 'gestor',
                'fecha_nacimiento' => '1995-01-01',
                'role' => 'gestor',
            ],
        ];

        foreach ($usuarios as $datos) {
            $password = $this->passwordPara($datos['clave']);

            if ($password === null) {
                $variable = 'SEED_' . strtoupper($datos['clave']) . '_PASSWORD';
                $this->command?->warn("Se omite {$datos['email']}: define {$variable} en el .env para crearlo fuera de local.");
                continue;
            }

            User::firstOrCreate(
                ['email' => $datos['email']],
                [
                    'name' => $datos['name'],
                    'nombre_usuario' => $datos['nombre_usuario'],
                    'fecha_nacimiento' => $datos['fecha_nacimiento'],
                    'password' => Hash::make($password),
                    'role' => $datos['role'],
                ]
            );
        }
    }

    // Contraseña del .env; si no hay, la de pruebas solo en local/testing; si no, null
    private function passwordPara(string $clave): ?string
    {
        $password = config("app.seed_passwords.{$clave}");

        if (!empty($password)) {
            return $password;
        }

        return app()->environment('local', 'testing') ? self::PASSWORD_PRUEBAS : null;
    }
}
