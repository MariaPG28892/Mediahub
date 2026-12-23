<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Usuarios iniciales (admin y gestor). Fuera de local necesitan contraseña en el .env.
        $this->call(UserSeeder::class);

        // Usuario de pruebas: solo en local o tests, nunca en producción
        if (app()->environment('local', 'testing')
            && !User::where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }
    }
}
