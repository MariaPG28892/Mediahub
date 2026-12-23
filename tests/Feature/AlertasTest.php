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
}
