<?php

namespace Tests\Feature\Services;

use App\Services\RawgService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RawgServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.rawg.base_url' => 'https://rawg.test/api', 'services.rawg.key' => 'clave-falsa']);
        Cache::flush();
    }

    private function servicio(): RawgService
    {
        return new RawgService();
    }

    public function test_devuelve_los_datos_y_la_segunda_llamada_sale_de_la_cache(): void
    {
        Http::fake(['rawg.test/*' => Http::response(['id' => 3498, 'name' => 'GTA V'])]);

        $primera = $this->servicio()->getJuego(3498);
        $segunda = $this->servicio()->getJuego(3498);

        $this->assertSame('GTA V', $primera['name']);
        $this->assertSame($primera, $segunda);
        Http::assertSentCount(1);
    }

    public function test_envia_la_clave_de_api_en_la_peticion(): void
    {
        Http::fake(['rawg.test/*' => Http::response(['results' => []])]);

        $this->servicio()->getJuegosBonitos(1);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'key=clave-falsa'));
    }

    public function test_un_error_del_servidor_devuelve_vacio_y_no_se_cachea(): void
    {
        Http::fake(['rawg.test/*' => Http::sequence()
            ->push([], 500)
            ->push([], 500)
            ->push(['id' => 3498, 'name' => 'GTA V'])]);

        $this->assertSame([], $this->servicio()->getJuego(3498));
        $this->assertSame('GTA V', $this->servicio()->getJuego(3498)['name']);
    }

    public function test_si_no_hay_conexion_devuelve_vacio_sin_lanzar_excepcion(): void
    {
        Http::fake(fn () => throw new ConnectionException('sin red'));

        $this->assertSame([], $this->servicio()->getJuego(3498));
        $this->assertSame([], $this->servicio()->getGeneros());
    }

    public function test_un_fallo_deja_un_aviso_para_el_usuario(): void
    {
        Http::fake(['rawg.test/*' => Http::response([], 500)]);

        $this->servicio()->getJuegosBonitos(1);

        $this->assertStringContainsString('RAWG', (string) session('error'));
    }

    public function test_un_404_no_se_considera_una_caida_y_no_avisa(): void
    {
        Http::fake(['rawg.test/*' => Http::response([], 404)]);

        $this->assertSame([], $this->servicio()->getJuego(999999999));
        $this->assertNull(session('error'));
    }

    public function test_busquedas_distintas_no_comparten_cache(): void
    {
        Http::fake(['rawg.test/*' => Http::response(['results' => []])]);

        $this->servicio()->buscarJuegos('zelda');
        $this->servicio()->buscarJuegos('mario');
        $this->servicio()->buscarJuegos('zelda');

        Http::assertSentCount(2);
    }

    public function test_el_orden_se_traduce_a_los_parametros_de_rawg(): void
    {
        Http::fake(['rawg.test/*' => Http::response(['results' => []])]);

        $this->servicio()->getJuegosBonitos(1);
        $this->servicio()->getJuegosBonitos(1, 'nota');
        $this->servicio()->getJuegosPorGenero(4, 1, 'fecha');

        $peticion = fn (string $trozo) => fn (Request $r) => str_contains(urldecode($r->url()), $trozo);

        // Populares: más añadidos en los últimos 12 meses
        Http::assertSent(fn (Request $r) => str_contains(urldecode($r->url()), 'ordering=-added')
            && str_contains(urldecode($r->url()), 'dates=' . now()->subYear()->toDateString() . ',' . now()->toDateString()));
        // Nota: solo juegos con Metacritic de 70 o más
        Http::assertSent(fn (Request $r) => str_contains(urldecode($r->url()), 'ordering=-rating')
            && str_contains(urldecode($r->url()), 'metacritic=70,100'));
        // Recientes: más añadidos en los últimos 3 meses
        Http::assertSent($peticion('dates=' . now()->subMonths(3)->toDateString() . ',' . now()->toDateString()));
    }
}
