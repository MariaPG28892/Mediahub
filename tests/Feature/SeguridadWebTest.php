<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeguridadWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_respuestas_llevan_cabeceras_de_seguridad(): void
    {
        $this->get(route('login'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy');
    }

    public function test_las_redirecciones_tambien_llevan_las_cabeceras(): void
    {
        $this->get(route('inicio_peliculas'))
            ->assertRedirect(route('login'))
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_las_paginas_con_layout_tienen_meta_description(): void
    {
        config(['services.tmdb.base_url' => 'https://tmdb.test/3', 'services.tmdb.token' => 'x']);
        Http::fake(['tmdb.test/*' => Http::response(['results' => [], 'total_results' => 0])]);

        $this->actingAs(User::factory()->create())->get(route('inicio_peliculas'))
            ->assertOk()
            ->assertSee('<meta name="description"', false);
    }

    public function test_la_descripcion_de_un_videojuego_no_ejecuta_html_de_la_api(): void
    {
        config(['services.rawg.base_url' => 'https://rawg.test/api', 'services.rawg.key' => 'x']);
        Http::fake(['rawg.test/api/games/900*' => Http::response([
            'id' => 900, 'name' => 'Juego XSS',
            'description_raw' => "Línea 1\n<script>alert('xss')</script>",
            'genres' => [], 'platforms' => [], 'developers' => [], 'publishers' => [], 'tags' => [],
        ])]);

        $this->actingAs(User::factory()->create())->get(route('ver_detalle_videojuego', 900))
            ->assertOk()
            ->assertDontSee("<script>alert('xss')</script>", false)
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('Línea 1<br', false); // los saltos de línea se conservan
    }
}
