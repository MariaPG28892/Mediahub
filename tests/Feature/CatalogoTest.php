<?php

namespace Tests\Feature;

use App\Models\ContenidoControl;
use App\Models\Lista;
use App\Models\Pelicula;
use App\Models\ResenaPelicula;
use App\Models\ResenaVideojuego;
use App\Models\Serie;
use App\Models\User;
use App\Models\Videojuego;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Cubre catálogo, detalle, estado, puntuación, listas y ocultar/mostrar
 * de películas, series y videojuegos, con las APIs simuladas.
 */
class CatalogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.tmdb.base_url' => 'https://tmdb.test/3',
            'services.tmdb.token' => 'token-falso',
            'services.rawg.base_url' => 'https://rawg.test/api',
            'services.rawg.key' => 'clave-falsa',
        ]);
    }

    /** Respuestas simuladas de las dos APIs. */
    private function fakeApis(bool $caidas = false): void
    {
        Http::fake(function (Request $request) use ($caidas) {
            if ($caidas) {
                return Http::response([], 500);
            }

            $url = $request->url();
            $pelicula = ['id' => 550, 'title' => 'Peli Uno', 'poster_path' => '/p.jpg', 'backdrop_path' => '/b.jpg',
                'overview' => 'Sinopsis de peli', 'release_date' => '1999-10-15', 'vote_average' => 8.4,
                'genres' => [['id' => 1, 'name' => 'Drama']], 'genre_ids' => [1],
                'budget' => 63000000, 'production_companies' => [['name' => 'Fox 2000']],
                'videos' => ['results' => [['site' => 'YouTube', 'key' => 'abc123', 'type' => 'Trailer', 'iso_639_1' => 'es']]]];
            $serie = ['id' => 77, 'name' => 'Serie Uno', 'poster_path' => '/s.jpg', 'backdrop_path' => '/sb.jpg',
                'overview' => 'Sinopsis de serie', 'first_air_date' => '2020-01-02', 'vote_average' => 7.5,
                'status' => 'Ended', 'created_by' => [['name' => 'Creador Uno']], 'seasons' => [['season_number' => 0, 'name' => 'Especiales', 'episode_count' => 3], ['season_number' => 1, 'name' => 'Temporada 1', 'episode_count' => 10, 'air_date' => '2020-01-02']], 'number_of_seasons' => 2, 'number_of_episodes' => 20,
                'genres' => [['id' => 2, 'name' => 'Comedia']], 'genre_ids' => [2]];
            $juego = ['id' => 900, 'name' => 'Juego Uno', 'background_image' => 'https://img.test/j.jpg',
                'description_raw' => 'Sinopsis de juego', 'released' => '2018-05-05', 'rating' => 4.2,
                'genres' => [['id' => 4, 'name' => 'Action']], 'platforms' => [['platform' => ['name' => 'PC', 'slug' => 'pc']]],
                'metacritic' => 88, 'developers' => [['name' => 'Estudio']], 'publishers' => [['name' => 'Editora']], 'tags' => [['name' => 'Indie']]];

            return match (true) {
                str_contains($url, 'tmdb.test/3/movie/550/credits'), str_contains($url, 'tmdb.test/3/tv/77/credits')
                    => Http::response(['cast' => [['name' => 'Actor Uno', 'character' => 'X', 'profile_path' => null]], 'crew' => [['name' => 'Director Uno', 'job' => 'Director']]]),
                str_contains($url, 'tmdb.test/3/movie/550') => Http::response($pelicula),
                str_contains($url, 'tmdb.test/3/tv/77') => Http::response($serie),
                str_contains($url, 'tmdb.test/3/') && str_contains($url, '/tv') => Http::response(['results' => [$serie], 'total_results' => 1]),
                str_contains($url, 'tmdb.test/3/') => Http::response(['results' => [$pelicula], 'total_results' => 1]),
                str_contains($url, 'rawg.test/api/genres') => Http::response(['results' => [['id' => 4, 'name' => 'Action']]]),
                str_contains($url, 'rawg.test/api/games/900/screenshots') => Http::response(['results' => [['image' => 'https://img.test/cap1.jpg']]]),
                str_contains($url, 'rawg.test/api/games/900') => Http::response($juego),
                str_contains($url, 'rawg.test/api/games') => Http::response(['results' => [$juego]]),
                default => Http::response([], 404),
            };
        });
    }

    private function usuario(string $rol = 'usuario'): User
    {
        return User::factory()->create(['role' => $rol]);
    }

    private function ocultar(string $tipo, int $apiId): void
    {
        ContenidoControl::create(['tipo' => $tipo, 'api_id' => $apiId, 'visible' => false]);
    }

    // ---------------------------------------------------------------- catálogos

    public function test_los_catalogos_requieren_iniciar_sesion(): void
    {
        foreach (['inicio_peliculas', 'inicio_series', 'inicio_videojuegos'] as $ruta) {
            $this->get(route($ruta))->assertRedirect(route('login'));
        }
        $this->get(route('ver_detalle_pelicula', 550))->assertRedirect(route('login'));
    }

    public function test_el_catalogo_de_peliculas_lista_los_resultados(): void
    {
        $this->fakeApis();

        $this->actingAs($this->usuario())->get(route('inicio_peliculas'))
            ->assertOk()->assertSee('Peli Uno');
    }

    public function test_el_catalogo_de_peliculas_esconde_las_ocultas(): void
    {
        $this->fakeApis();
        $this->ocultar('pelicula', 550);

        $this->actingAs($this->usuario())->get(route('inicio_peliculas'))
            ->assertOk()->assertDontSee('Peli Uno');
    }

    public function test_el_catalogo_de_series_lista_y_esconde_las_ocultas(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('inicio_series'))->assertOk()->assertSee('Serie Uno');

        $this->ocultar('serie', 77);
        $this->actingAs($usuario)->get(route('inicio_series'))->assertOk()->assertDontSee('Serie Uno');
    }

    public function test_el_catalogo_de_videojuegos_lista_los_resultados(): void
    {
        $this->fakeApis();

        $this->actingAs($this->usuario())->get(route('inicio_videojuegos'))
            ->assertOk()->assertSee('Juego Uno');
    }

    public function test_las_fichas_de_detalle_muestran_la_cabecera_con_fondo_nota_fecha_y_generos(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('ver_detalle_pelicula', 550))->assertOk()
            ->assertSee('class="detalle-hero"', false)
            ->assertSee('image.tmdb.org/t/p/w1280/b.jpg', false)
            ->assertSeeInOrder(['Peli Uno', '8.4', '15/10/1999', 'Drama']);
        $this->actingAs($usuario)->get(route('ver_detalle_serie', 77))->assertOk()
            ->assertSee('image.tmdb.org/t/p/w1280/sb.jpg', false)
            ->assertSeeInOrder(['Serie Uno', '7.5', '02/01/2020', 'Comedia']);
        $this->actingAs($usuario)->get(route('ver_detalle_videojuego', 900))->assertOk()
            ->assertSee('https://img.test/j.jpg', false)
            ->assertSeeInOrder(['Juego Uno', '4.2', '05/05/2018', 'Action']);
    }

    public function test_las_fichas_muestran_trailer_equipo_temporadas_y_capturas(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('ver_detalle_pelicula', 550))->assertOk()
            ->assertSee('data-trailer="abc123"', false)
            ->assertSee('Director Uno')->assertSee('Fox 2000')->assertSee('$63.000.000');
        $this->actingAs($usuario)->get(route('ver_detalle_serie', 77))->assertOk()
            ->assertSee('Creador Uno')->assertSee('Temporada 1')->assertSee('10 episodios')
            ->assertDontSee('Especiales');
        $this->actingAs($usuario)->get(route('ver_detalle_videojuego', 900))->assertOk()
            ->assertSee('Estudio')->assertSee('Editora')->assertSee('88/100')->assertSee('Indie')
            ->assertSee('data-imagen="https://img.test/cap1.jpg"', false);
    }

    public function test_los_catalogos_muestran_un_destacado_y_el_panel_de_informacion_de_cada_tarjeta(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('inicio_peliculas'))->assertOk()
            ->assertSee('Película destacada')
            ->assertSee('image.tmdb.org/t/p/w1280/b.jpg', false)
            ->assertSee('<span class="info-anio">1999</span>', false)
            ->assertSee('Sinopsis de peli');
        $this->actingAs($usuario)->get(route('inicio_series'))->assertOk()
            ->assertSee('Serie destacada')
            ->assertSee('<span class="info-anio">2020</span>', false);
        $this->actingAs($usuario)->get(route('inicio_videojuegos'))->assertOk()
            ->assertSee('Videojuego destacado')
            ->assertSee('<span class="info-anio">2018</span>', false)
            ->assertSee('Action');
    }

    public function test_el_destacado_no_aparece_en_las_busquedas_ni_en_las_paginas_siguientes(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('buscar_pelicula', ['q' => 'peli']))->assertOk()->assertDontSee('Película destacada');
        $this->actingAs($usuario)->get(route('inicio_peliculas', ['page' => 2]))->assertDontSee('Película destacada');
    }

    public function test_buscar_sin_texto_vuelve_al_catalogo_de_peliculas_y_series(): void
    {
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('buscar_pelicula'))->assertRedirect(route('inicio_peliculas'));
        $this->actingAs($usuario)->get(route('buscar_serie'))->assertRedirect(route('inicio_series'));
    }

    public function test_las_busquedas_muestran_resultados(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('buscar_pelicula', ['q' => 'peli']))->assertOk()->assertSee('Peli Uno');
        $this->actingAs($usuario)->get(route('buscar_serie', ['q' => 'serie']))->assertOk()->assertSee('Serie Uno');
        $this->actingAs($usuario)->get(route('buscar_videojuego', ['q' => 'juego']))->assertOk()->assertSee('Juego Uno');
    }

    public function test_la_busqueda_esconde_los_ocultos_de_peliculas_y_videojuegos(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();
        $this->ocultar('pelicula', 550);
        $this->ocultar('videojuego', 900);

        $this->actingAs($usuario)->get(route('buscar_pelicula', ['q' => 'peli']))->assertDontSee('Peli Uno');
        $this->actingAs($usuario)->get(route('buscar_videojuego', ['q' => 'juego']))->assertDontSee('Juego Uno');
    }

    public function test_filtrar_por_genero_muestra_resultados(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('peliculas_genero', 18))->assertOk()->assertSee('Peli Uno');
        $this->actingAs($usuario)->get(route('series_genero', 35))->assertOk()->assertSee('Serie Uno');
        $this->actingAs($usuario)->get(route('videojuegos_genero', 4))->assertOk()->assertSee('Juego Uno');
    }

    // ------------------------------------------------------------------ detalle

    public function test_el_detalle_muestra_el_contenido(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('ver_detalle_pelicula', 550))
            ->assertOk()->assertSee('Peli Uno')->assertSee('Actor Uno')->assertSee('15/10/1999')->assertSee('8.4');
        $this->actingAs($usuario)->get(route('ver_detalle_serie', 77))
            ->assertOk()->assertSee('Serie Uno')->assertSee('02/01/2020');
        $this->actingAs($usuario)->get(route('ver_detalle_videojuego', 900))
            ->assertOk()->assertSee('Juego Uno')->assertSee('05/05/2018');
    }

    public function test_el_detalle_da_503_si_la_api_esta_caida(): void
    {
        $this->fakeApis(caidas: true);
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('ver_detalle_pelicula', 550))->assertStatus(503);
        $this->actingAs($usuario)->get(route('ver_detalle_serie', 77))->assertStatus(503);
        $this->actingAs($usuario)->get(route('ver_detalle_videojuego', 900))->assertStatus(503);
    }

    public function test_el_contenido_oculto_solo_lo_ven_gestor_y_admin(): void
    {
        $this->fakeApis();
        $this->ocultar('pelicula', 550);
        $this->ocultar('serie', 77);
        $this->ocultar('videojuego', 900);

        $rutas = [route('ver_detalle_pelicula', 550), route('ver_detalle_serie', 77), route('ver_detalle_videojuego', 900)];

        foreach ($rutas as $ruta) {
            $this->actingAs($this->usuario('usuario'))->get($ruta)->assertForbidden();
            $this->actingAs($this->usuario('gestor'))->get($ruta)->assertOk();
            $this->actingAs($this->usuario('admin'))->get($ruta)->assertOk();
        }
    }

    public function test_el_detalle_muestra_solo_las_resenas_aprobadas(): void
    {
        $this->fakeApis();
        $autor = $this->usuario();
        $pelicula = Pelicula::create(['tmdb_id' => 550, 'titulo' => 'Peli Uno']);
        ResenaPelicula::create(['user_id' => $autor->id, 'pelicula_id' => $pelicula->id, 'contenido' => 'Texto aprobado', 'aprobada' => true]);
        ResenaPelicula::create(['user_id' => $autor->id, 'pelicula_id' => $pelicula->id, 'contenido' => 'Texto pendiente', 'aprobada' => false]);

        $this->actingAs($this->usuario())->get(route('ver_detalle_pelicula', 550))
            ->assertSee('Texto aprobado')->assertDontSee('Texto pendiente');
    }

    // ------------------------------------------------- estado, puntuación, listas

    public function test_cambiar_el_estado_guarda_la_pelicula_y_la_relacion(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->post(route('guardar_estado_pelicula'), ['pelicula_id' => 550, 'estado' => 'favorito'])
            ->assertSessionHas('mensaje');

        $pelicula = Pelicula::where('tmdb_id', 550)->firstOrFail();
        $this->assertSame('Peli Uno', $pelicula->titulo);
        $this->assertSame(['Drama'], $pelicula->generos()->pluck('nombre')->all());
        $this->assertDatabaseHas('pelicula_user', ['user_id' => $usuario->id, 'pelicula_id' => $pelicula->id, 'estado' => 'favorito']);
    }

    public function test_puntuar_una_pelicula_la_marca_vista_y_cambiar_estado_conserva_la_nota(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->post(route('guardar_rating'), ['pelicula_id' => 550, 'puntuacion' => 4]);
        $pelicula = Pelicula::where('tmdb_id', 550)->firstOrFail();
        $this->assertDatabaseHas('pelicula_user', ['pelicula_id' => $pelicula->id, 'estado' => 'vista', 'puntuacion' => 4]);

        $this->actingAs($usuario)->post(route('guardar_estado_pelicula'), ['pelicula_id' => 550, 'estado' => 'favorito']);
        $this->assertDatabaseHas('pelicula_user', ['pelicula_id' => $pelicula->id, 'estado' => 'favorito', 'puntuacion' => 4]);
    }

    public function test_series_guardan_estado_y_puntuacion_sin_perder_la_nota(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->post(route('guardar_rating_serie'), ['serie_id' => 77, 'puntuacion' => 5])
            ->assertRedirect(route('ver_detalle_serie', 77));
        $serie = Serie::where('tmdb_id', 77)->firstOrFail();
        $this->assertSame(20, $serie->numero_episodios);
        $this->assertDatabaseHas('serie_user', ['serie_id' => $serie->id, 'estado' => 'vista', 'puntuacion' => 5]);

        $this->actingAs($usuario)->post(route('guardar_estado_serie'), ['serie_id' => 77, 'estado' => 'pendiente']);
        $this->assertDatabaseHas('serie_user', ['serie_id' => $serie->id, 'estado' => 'pendiente', 'puntuacion' => 5]);
    }

    public function test_videojuegos_guardan_estado_y_puntuacion(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->post(route('guardar_estado_videojuego'), ['videojuego_id' => 900, 'estado' => 'pendiente'])
            ->assertSessionHas('mensaje');
        $juego = Videojuego::where('rawg_id', 900)->firstOrFail();
        $this->assertSame('Juego Uno', $juego->nombre);
        $this->assertSame(['PC'], $juego->plataformas);
        $this->assertDatabaseHas('videojuego_user', ['videojuego_id' => $juego->id, 'estado' => 'pendiente']);

        $this->actingAs($usuario)->post(route('guardar_rating_videojuego'), ['videojuego_id' => 900, 'puntuacion' => 3]);
        $this->assertDatabaseHas('videojuego_user', ['videojuego_id' => $juego->id, 'estado' => 'pendiente', 'puntuacion' => 3]);
    }

    public function test_los_estados_validos_dependen_del_tipo(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->post(route('guardar_estado_pelicula'), ['pelicula_id' => 550, 'estado' => 'jugado'])
            ->assertSessionHasErrors('estado');
        $this->actingAs($usuario)->post(route('guardar_estado_videojuego'), ['videojuego_id' => 900, 'estado' => 'vista'])
            ->assertSessionHasErrors('estado');
        $this->actingAs($usuario)->post(route('guardar_rating'), ['pelicula_id' => 550, 'puntuacion' => 9])
            ->assertSessionHasErrors('puntuacion');
    }

    public function test_si_la_api_cae_no_se_guarda_nada(): void
    {
        $this->fakeApis(caidas: true);
        $usuario = $this->usuario();

        $this->actingAs($usuario)->post(route('guardar_estado_pelicula'), ['pelicula_id' => 550, 'estado' => 'vista'])->assertStatus(503);
        $this->actingAs($usuario)->post(route('guardar_estado_serie'), ['serie_id' => 77, 'estado' => 'vista'])->assertStatus(503);
        $this->actingAs($usuario)->post(route('guardar_estado_videojuego'), ['videojuego_id' => 900, 'estado' => 'jugado'])->assertStatus(503);

        $this->assertDatabaseCount('peliculas', 0);
        $this->assertDatabaseCount('series', 0);
        $this->assertDatabaseCount('videojuegos', 0);
    }

    public function test_anadir_a_una_lista_de_estado_o_personalizada(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();
        $lista = Lista::create(['user_id' => $usuario->id, 'nombre' => 'Mi lista', 'tipo' => 'pelicula']);

        $this->actingAs($usuario)->post(route('guardar_en_lista'), ['pelicula_id' => 550, 'lista_id' => 'vista']);
        $pelicula = Pelicula::where('tmdb_id', 550)->firstOrFail();
        $this->assertDatabaseHas('pelicula_user', ['pelicula_id' => $pelicula->id, 'estado' => 'vista']);

        $this->actingAs($usuario)->post(route('guardar_en_lista'), ['pelicula_id' => 550, 'lista_id' => $lista->id]);
        $this->assertDatabaseHas('lista_pelicula', ['lista_id' => $lista->id, 'pelicula_id' => $pelicula->id]);
    }

    public function test_no_se_puede_anadir_a_la_lista_de_otro_usuario_ni_de_otro_tipo(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();
        $ajena = Lista::create(['user_id' => $this->usuario()->id, 'nombre' => 'Ajena', 'tipo' => 'pelicula']);
        $deSeries = Lista::create(['user_id' => $usuario->id, 'nombre' => 'Series', 'tipo' => 'serie']);

        $this->actingAs($usuario)->post(route('guardar_en_lista'), ['pelicula_id' => 550, 'lista_id' => $ajena->id])->assertNotFound();
        $this->actingAs($usuario)->post(route('guardar_en_lista'), ['pelicula_id' => 550, 'lista_id' => $deSeries->id])->assertNotFound();
        $this->actingAs($usuario)->post(route('serie_guardar_lista'), ['serie_id' => 77, 'lista_id' => $ajena->id])->assertNotFound();
        $this->actingAs($usuario)->post(route('videojuego_guardar_lista'), ['videojuego_id' => 900, 'lista_id' => $ajena->id])->assertNotFound();
    }

    public function test_series_y_videojuegos_se_anaden_a_sus_listas(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();
        $listaSerie = Lista::create(['user_id' => $usuario->id, 'nombre' => 'S', 'tipo' => 'serie']);
        $listaJuego = Lista::create(['user_id' => $usuario->id, 'nombre' => 'J', 'tipo' => 'videojuego']);

        $this->actingAs($usuario)->post(route('serie_guardar_lista'), ['serie_id' => 77, 'lista_id' => $listaSerie->id]);
        $this->actingAs($usuario)->post(route('videojuego_guardar_lista'), ['videojuego_id' => 900, 'lista_id' => $listaJuego->id]);
        $this->actingAs($usuario)->post(route('videojuego_guardar_lista'), ['videojuego_id' => 900, 'lista_id' => 'favorito']);

        $this->assertSame(1, $listaSerie->series()->count());
        $this->assertSame(1, $listaJuego->videojuegos()->count());
        $this->assertDatabaseHas('videojuego_user', ['estado' => 'favorito']);
    }

    // ------------------------------------------------------- ocultar y mostrar

    public function test_el_gestor_oculta_y_muestra_contenido(): void
    {
        $gestor = $this->usuario('gestor');

        $casos = [
            ['pelicula', 'pelicula_ocultar', 'pelicula_mostrar', 'pelicula_id'],
            ['serie', 'serie_ocultar', 'serie_mostrar', 'serie_id'],
            ['videojuego', 'videojuego_ocultar', 'videojuego_mostrar', 'videojuego_id'],
        ];

        foreach ($casos as [$tipo, $ocultar, $mostrar, $campo]) {
            $this->actingAs($gestor)->post(route($ocultar), [$campo => 123])->assertSessionHas('mensaje');
            $this->assertFalse((bool) ContenidoControl::where('tipo', $tipo)->where('api_id', 123)->value('visible'));

            $this->actingAs($gestor)->post(route($mostrar), [$campo => 123])->assertSessionHas('mensaje');
            $this->assertTrue((bool) ContenidoControl::where('tipo', $tipo)->where('api_id', 123)->value('visible'));
        }
    }

    public function test_un_usuario_normal_no_puede_ocultar_contenido(): void
    {
        $usuario = $this->usuario('usuario');

        foreach ([['pelicula_ocultar', 'pelicula_id'], ['serie_ocultar', 'serie_id'], ['videojuego_ocultar', 'videojuego_id']] as [$ruta, $campo]) {
            $this->actingAs($usuario)->post(route($ruta), [$campo => 123])->assertForbidden();
        }

        $this->assertDatabaseCount('contenido_control', 0);
    }

    // ------------------------------------------- fallos corregidos (videojuegos)

    public function test_el_catalogo_de_videojuegos_esconde_los_ocultos(): void
    {
        $this->fakeApis();
        $this->ocultar('videojuego', 900);

        $this->actingAs($this->usuario())->get(route('inicio_videojuegos'))
            ->assertOk()->assertDontSee('Juego Uno');
    }

    public function test_el_filtro_de_genero_de_videojuegos_esconde_los_ocultos(): void
    {
        $this->fakeApis();
        $this->ocultar('videojuego', 900);

        $this->actingAs($this->usuario())->get(route('videojuegos_genero', 4))
            ->assertOk()->assertDontSee('Juego Uno');
    }

    public function test_buscar_videojuegos_sin_texto_vuelve_al_catalogo(): void
    {
        $this->actingAs($this->usuario())->get(route('buscar_videojuego'))
            ->assertRedirect(route('inicio_videojuegos'));
    }

    public function test_las_resenas_aprobadas_de_un_videojuego_las_ve_cualquier_usuario(): void
    {
        $this->fakeApis();
        $autor = $this->usuario();
        $juego = Videojuego::create(['rawg_id' => 900, 'nombre' => 'Juego Uno']);
        ResenaVideojuego::create(['user_id' => $autor->id, 'videojuego_id' => $juego->id, 'contenido' => 'Reseña aprobada', 'aprobada' => true]);
        ResenaVideojuego::create(['user_id' => $autor->id, 'videojuego_id' => $juego->id, 'contenido' => 'Reseña pendiente', 'aprobada' => false]);

        // Un usuario que no ha guardado el juego tampoco tiene relación con él
        $this->actingAs($this->usuario())->get(route('ver_detalle_videojuego', 900))
            ->assertOk()->assertSee('Reseña aprobada')->assertDontSee('Reseña pendiente');
    }

    public function test_cambiar_el_estado_de_un_videojuego_conserva_la_puntuacion(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->post(route('guardar_rating_videojuego'), ['videojuego_id' => 900, 'puntuacion' => 4]);
        $this->actingAs($usuario)->post(route('guardar_estado_videojuego'), ['videojuego_id' => 900, 'estado' => 'favorito']);

        $juego = Videojuego::where('rawg_id', 900)->firstOrFail();
        $this->assertDatabaseHas('videojuego_user', ['videojuego_id' => $juego->id, 'estado' => 'favorito', 'puntuacion' => 4]);
    }

    // ------------------------------------------------------------ accesibilidad

    public function test_todas_las_imagenes_de_catalogos_y_detalles_tienen_texto_alternativo(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $rutas = [
            route('inicio_peliculas'), route('inicio_series'), route('inicio_videojuegos'),
            route('ver_detalle_pelicula', 550), route('ver_detalle_serie', 77), route('ver_detalle_videojuego', 900),
        ];

        foreach ($rutas as $ruta) {
            $html = $this->actingAs($usuario)->get($ruta)->assertOk()->getContent();
            preg_match_all('/<img\b[^>]*>/i', $html, $imagenes);

            foreach ($imagenes[0] as $img) {
                $this->assertMatchesRegularExpression('/\salt="/', $img, "Imagen sin alt en {$ruta}: {$img}");
            }
        }
    }

    public function test_una_busqueda_sin_resultados_ofrece_volver_al_catalogo(): void
    {
        Http::fake(fn () => Http::response(['results' => [], 'total_results' => 0]));
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('buscar_pelicula', ['q' => 'nada']))
            ->assertOk()->assertSee('No se encontraron resultados')->assertSee(route('inicio_peliculas'));
        $this->actingAs($usuario)->get(route('buscar_serie', ['q' => 'nada']))
            ->assertOk()->assertSee(route('inicio_series'));
    }

    public function test_los_buscadores_tienen_etiqueta_accesible(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        foreach (['inicio_peliculas', 'inicio_series', 'inicio_videojuegos'] as $ruta) {
            $this->actingAs($usuario)->get(route($ruta))
                ->assertSee('aria-label="Buscar', false)
                ->assertSee('aria-label="Filtrar por género"', false);
        }
    }

    // ------------------------------------------------------------------- orden

    public function test_los_catalogos_ordenan_segun_el_parametro_y_conservan_el_orden_en_la_paginacion(): void
    {
        $this->fakeApis();
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('inicio_peliculas', ['orden' => 'nota']))
            ->assertOk()->assertSee('<option value="nota" selected>', false);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'tmdb.test') && str_contains($r->url(), 'vote_average.desc'));

        $this->actingAs($usuario)->get(route('inicio_series', ['orden' => 'fecha']))->assertOk();
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'first_air_date.desc'));

        $this->actingAs($usuario)->get(route('inicio_videojuegos', ['orden' => 'nota']))->assertOk();
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'rawg.test') && str_contains($r->url(), 'metacritic=70'));

        $this->actingAs($usuario)->get(route('peliculas_genero', [18, 'orden' => 'fecha']))->assertOk();
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'with_genres=18') && str_contains($r->url(), 'primary_release_date.desc'));
    }

    public function test_los_videojuegos_ofrecen_el_orden_de_siempre_sin_limite_de_fechas(): void
    {
        $this->fakeApis();

        $this->actingAs($this->usuario())->get(route('inicio_videojuegos', ['orden' => 'siempre']))
            ->assertOk()->assertSee('<option value="siempre" selected>', false);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'rawg.test')
            && str_contains($r->url(), 'ordering=-added') && ! str_contains($r->url(), 'dates='));

        // Películas y series no tienen esa opción en el selector.
        $this->actingAs($this->usuario())->get(route('inicio_peliculas'))
            ->assertOk()->assertDontSee('value="siempre"', false);
    }

    public function test_un_orden_desconocido_se_trata_como_popularidad(): void
    {
        $this->fakeApis();

        $this->actingAs($this->usuario())->get(route('inicio_peliculas', ['orden' => 'cualquier-cosa']))
            ->assertOk()->assertSee('<option value="popularidad" selected>', false);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'popularity.desc'));
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'cualquier-cosa'));
    }

    public function test_las_busquedas_no_muestran_el_selector_de_orden(): void
    {
        $this->fakeApis();

        $this->actingAs($this->usuario())->get(route('buscar_pelicula', ['q' => 'peli']))
            ->assertOk()->assertDontSee('id="selectOrden"', false);
    }

    /** Simula una película con plataformas y recomendaciones (y una serie, para comprobar la otra ficha). */
    private function fakeConProveedores(): void
    {
        $proveedores = ['results' => [
            'ES' => [
                'link' => 'https://www.themoviedb.org/movie/550/watch?locale=ES',
                'flatrate' => [['provider_name' => 'Plataforma Uno', 'logo_path' => '/uno.jpg', 'display_priority' => 1]],
                'rent' => [['provider_name' => 'Tienda Dos', 'logo_path' => '/dos.jpg', 'display_priority' => 2]],
            ],
            'US' => ['flatrate' => [['provider_name' => 'Solo Americana', 'logo_path' => '/us.jpg', 'display_priority' => 1]]],
        ]];
        $recomendaciones = ['results' => [
            ['id' => 601, 'title' => 'Parecida Uno', 'poster_path' => '/r1.jpg', 'vote_average' => 7.9, 'overview' => 'Algo'],
            ['id' => 602, 'title' => 'Parecida Oculta', 'poster_path' => '/r2.jpg', 'vote_average' => 6.0, 'overview' => 'Algo'],
            ['id' => 603, 'title' => 'Parecida Sin Poster', 'poster_path' => null, 'overview' => 'Algo'],
        ]];

        Http::fake(function (Request $request) use ($proveedores, $recomendaciones) {
            $url = $request->url();

            return match (true) {
                str_contains($url, '/credits') => Http::response(['cast' => [], 'crew' => []]),
                str_contains($url, 'tmdb.test/3/movie/550') => Http::response([
                    'id' => 550, 'title' => 'Peli Uno', 'poster_path' => '/p.jpg', 'overview' => 'Sinopsis', 'release_date' => '1999-10-15',
                    'vote_average' => 8.4, 'genres' => [], 'watch/providers' => $proveedores, 'recommendations' => $recomendaciones,
                ]),
                str_contains($url, 'tmdb.test/3/tv/77') => Http::response([
                    'id' => 77, 'name' => 'Serie Uno', 'poster_path' => '/s.jpg', 'overview' => 'Sinopsis', 'first_air_date' => '2020-01-02',
                    'vote_average' => 7.5, 'genres' => [], 'seasons' => [], 'watch/providers' => ['results' => []],
                    'recommendations' => ['results' => [['id' => 701, 'name' => 'Serie Parecida', 'poster_path' => '/sr.jpg', 'vote_average' => 8.1, 'overview' => 'Algo']]],
                ]),
                default => Http::response([], 404),
            };
        });
    }

    public function test_la_ficha_muestra_donde_verla_solo_en_espana_y_pide_las_plataformas_en_la_misma_peticion(): void
    {
        $this->fakeConProveedores();

        $this->actingAs($this->usuario())->get(route('ver_detalle_pelicula', 550))->assertOk()
            ->assertSee('Dónde verla')->assertSee('Incluido en tu suscripción')->assertSee('Alquiler')
            ->assertSee('Plataforma Uno')->assertSee('Tienda Dos')->assertSee('JustWatch')
            ->assertSee('image.tmdb.org/t/p/w92/uno.jpg', false)
            ->assertDontSee('Solo Americana')->assertDontSee('Compra');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'tmdb.test/3/movie/550')
            && !str_contains($r->url(), 'credits')
            && str_contains(urldecode($r->url()), 'watch/providers') && str_contains($r->url(), 'recommendations'));
    }

    public function test_si_no_hay_plataformas_no_se_muestra_la_seccion(): void
    {
        $this->fakeConProveedores();

        $this->actingAs($this->usuario())->get(route('ver_detalle_serie', 77))->assertOk()
            ->assertDontSee('Dónde verla')->assertDontSee('JustWatch');
    }

    public function test_la_ficha_muestra_recomendadas_sin_poster_ni_ocultas(): void
    {
        $this->fakeConProveedores();
        ContenidoControl::create(['tipo' => 'pelicula', 'api_id' => 602, 'visible' => false]);
        $usuario = $this->usuario();

        $this->actingAs($usuario)->get(route('ver_detalle_pelicula', 550))->assertOk()
            ->assertSee('Si te gustó esta película')->assertSee('Parecida Uno')
            ->assertSee('href="' . route('ver_detalle_pelicula', 601) . '"', false)
            ->assertDontSee('Parecida Oculta')->assertDontSee('Parecida Sin Poster');
        $this->actingAs($usuario)->get(route('ver_detalle_serie', 77))->assertOk()
            ->assertSee('Si te gustó esta serie')->assertSee('Serie Parecida')
            ->assertSee('href="' . route('ver_detalle_serie', 701) . '"', false);
    }
}
