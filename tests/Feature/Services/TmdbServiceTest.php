<?php

namespace Tests\Feature\Services;

use App\Services\TmdbService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TmdbServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.tmdb.base_url' => 'https://tmdb.test/3', 'services.tmdb.token' => 'token-falso']);
        Cache::flush();
    }

    private function servicio(): TmdbService
    {
        return new TmdbService();
    }

    public function test_devuelve_los_datos_y_la_segunda_llamada_sale_de_la_cache(): void
    {
        Http::fake(['tmdb.test/*' => Http::response(['id' => 550, 'title' => 'Fight Club'])]);

        $primera = $this->servicio()->getPelicula(550);
        $segunda = $this->servicio()->getPelicula(550);

        $this->assertSame('Fight Club', $primera['title']);
        $this->assertSame($primera, $segunda);
        Http::assertSentCount(1);
    }

    public function test_envia_el_token_en_la_cabecera(): void
    {
        Http::fake(['tmdb.test/*' => Http::response(['id' => 1])]);

        $this->servicio()->getPelicula(1);

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer token-falso'));
    }

    public function test_distintos_parametros_no_comparten_cache(): void
    {
        Http::fake(['tmdb.test/*' => Http::response(['results' => []])]);

        $this->servicio()->getPeliculasPopulares(1);
        $this->servicio()->getPeliculasPopulares(2);

        Http::assertSentCount(2);
    }

    public function test_un_error_del_servidor_devuelve_vacio_y_no_se_cachea(): void
    {
        // Dos 500 (la petición se reintenta una vez) y después la API se recupera
        Http::fake(['tmdb.test/*' => Http::sequence()
            ->push([], 500)
            ->push([], 500)
            ->push(['id' => 550, 'title' => 'Fight Club'])]);

        $this->assertSame([], $this->servicio()->getPelicula(550));

        // Si el error se hubiera cacheado, esto seguiría devolviendo []
        $this->assertSame('Fight Club', $this->servicio()->getPelicula(550)['title']);
    }

    public function test_si_no_hay_conexion_devuelve_vacio_sin_lanzar_excepcion(): void
    {
        Http::fake(fn () => throw new ConnectionException('sin red'));

        $this->assertSame([], $this->servicio()->getPelicula(550));
        $this->assertSame([], $this->servicio()->getSerie(1399));
    }

    public function test_un_fallo_de_conexion_deja_un_aviso_para_el_usuario(): void
    {
        Http::fake(['tmdb.test/*' => Http::response([], 500)]);

        $this->servicio()->getPeliculasPopulares(1);

        $this->assertStringContainsString('TMDB', (string) session('error'));
    }

    public function test_un_404_no_se_considera_una_caida_y_no_avisa(): void
    {
        Http::fake(['tmdb.test/*' => Http::response(['status_code' => 34], 404)]);

        $this->assertSame([], $this->servicio()->getPelicula(999999));
        $this->assertNull(session('error'));
    }

    public function test_filtra_peliculas_adultas_y_con_palabras_bloqueadas(): void
    {
        Http::fake(['tmdb.test/*' => Http::response(['results' => [
            ['id' => 1, 'title' => 'Normal', 'overview' => 'Una aventura familiar', 'adult' => false],
            ['id' => 2, 'title' => 'Adulta', 'overview' => 'Otra historia', 'adult' => true],
            ['id' => 3, 'title' => 'Bloqueada', 'overview' => 'Una historia de EROTIC y secretos', 'adult' => false],
            ['id' => 4, 'title' => 'Sin sinopsis', 'overview' => null, 'adult' => false],
        ]])]);

        $ids = collect($this->servicio()->getPeliculasPopulares()['results'])->pluck('id')->values()->all();

        $this->assertSame([1, 4], $ids);
    }

    public function test_el_filtro_tambien_se_aplica_en_busquedas_y_generos(): void
    {
        Http::fake(['tmdb.test/*' => Http::response(['results' => [
            ['id' => 1, 'overview' => 'Normal', 'adult' => false],
            ['id' => 2, 'overview' => 'affair secreto', 'adult' => false],
        ]])]);

        $busqueda = $this->servicio()->buscarPeliculas('algo');
        $genero = $this->servicio()->getPeliculasPorGenero(28);

        $this->assertCount(1, $busqueda['results']);
        $this->assertCount(1, $genero['results']);
    }

    public function test_si_la_api_falla_los_listados_no_rompen_el_filtro(): void
    {
        Http::fake(['tmdb.test/*' => Http::response([], 500)]);

        $this->assertSame(['results' => []], $this->servicio()->getPeliculasPopulares());
    }

    public function test_el_orden_se_traduce_a_los_parametros_de_tmdb(): void
    {
        Http::fake(['tmdb.test/*' => Http::response(['results' => []])]);
        $tmdb = new TmdbService();

        $tmdb->getPeliculasPopulares(1);
        $tmdb->getPeliculasPopulares(1, 'nota');
        $tmdb->getPeliculasPopulares(1, 'fecha');
        $tmdb->getSeriesPopulares(1);
        $tmdb->getSeriesPopulares(1, 'nota');
        $tmdb->getSeriesPorGenero(18, 1, 'fecha');

        $peticion = fn (string $trozo) => fn (Request $r) => str_contains(urldecode($r->url()), $trozo);

        Http::assertSent($peticion('discover/movie?') );
        Http::assertSent($peticion('sort_by=popularity.desc'));
        Http::assertSent($peticion('sort_by=vote_average.desc'));
        Http::assertSent($peticion('sort_by=primary_release_date.desc'));
        Http::assertSent($peticion('primary_release_date.lte=' . now()->toDateString()));
        Http::assertSent($peticion('/tv/popular'));
        Http::assertSent($peticion('discover/tv'));
        Http::assertSent($peticion('sort_by=first_air_date.desc'));
        // Por nota se exige un mínimo de votos
        Http::assertSent($peticion('vote_average.desc&vote_count.gte=300'));
    }

    public function test_dos_ordenes_distintos_no_comparten_cache(): void
    {
        Http::fake(['tmdb.test/*' => Http::response(['results' => []])]);
        $tmdb = new TmdbService();

        $tmdb->getPeliculasPopulares(1, 'nota');
        $tmdb->getPeliculasPopulares(1, 'fecha');
        $tmdb->getPeliculasPopulares(1, 'nota');

        Http::assertSentCount(2);
    }
}
