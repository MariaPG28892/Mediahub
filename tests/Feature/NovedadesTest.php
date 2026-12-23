<?php

namespace Tests\Feature;

use App\Models\ContenidoControl;
use App\Models\EpisodioVisto;
use App\Models\Genero;
use App\Models\Pelicula;
use App\Models\Serie;
use App\Models\User;
use App\Models\Videojuego;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Estadísticas del perfil, seguimiento de episodios y próximos estrenos, con las APIs simuladas.
 */
class NovedadesTest extends TestCase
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

    private function usuario(): User
    {
        return User::factory()->create(['role' => 'usuario']);
    }

    /** Serie 77 con una temporada de especiales, una de 3 episodios y otra de 2. */
    private function fakeSerie(): void
    {
        Http::fake(function (Request $request) {
            $url = $request->url();

            return match (true) {
                str_contains($url, '/credits') => Http::response(['cast' => [], 'crew' => []]),
                str_contains($url, 'tmdb.test/3/tv/77') => Http::response([
                    'id' => 77, 'name' => 'Serie Uno', 'poster_path' => '/s.jpg', 'overview' => 'Sinopsis', 'first_air_date' => '2020-01-02',
                    'vote_average' => 7.5, 'genres' => [['id' => 2, 'name' => 'Comedia']],
                    'seasons' => [
                        ['season_number' => 0, 'name' => 'Especiales', 'episode_count' => 4],
                        ['season_number' => 1, 'name' => 'Temporada 1', 'episode_count' => 3, 'air_date' => '2020-01-02'],
                        ['season_number' => 2, 'name' => 'Temporada 2', 'episode_count' => 2, 'air_date' => '2021-01-02'],
                    ],
                ]),
                default => Http::response([], 404),
            };
        });
    }

    private function marcar(User $u, string $accion, int $temporada, array $episodios = [])
    {
        return $this->actingAs($u)->post(route('guardar_episodios_serie', 77), [
            'temporada' => $temporada, 'accion' => $accion, 'episodios' => $episodios,
        ]);
    }

    private function vistos(User $u, int $temporada): array
    {
        return EpisodioVisto::where('user_id', $u->id)->where('temporada', $temporada)->orderBy('episodio')->pluck('episodio')->all();
    }

    // ---------- seguimiento de episodios ----------

    public function test_se_pueden_marcar_episodios_y_se_guardan_solo_los_que_existen(): void
    {
        $this->fakeSerie();
        $u = $this->usuario();

        $this->marcar($u, 'guardar', 1, [1, 3, 9, 3])->assertRedirect(route('ver_detalle_serie', 77) . '#seguimiento');

        $this->assertSame([1, 3], $this->vistos($u, 1));
        $this->assertDatabaseHas('series', ['tmdb_id' => 77]);
    }

    public function test_guardar_reemplaza_la_seleccion_anterior_y_quitar_todos_la_vacia(): void
    {
        $this->fakeSerie();
        $u = $this->usuario();

        $this->marcar($u, 'guardar', 1, [1, 2]);
        $this->marcar($u, 'guardar', 1, [2, 3]);
        $this->assertSame([2, 3], $this->vistos($u, 1));

        $this->marcar($u, 'ninguno', 1);
        $this->assertSame([], $this->vistos($u, 1));
    }

    public function test_marcar_toda_la_temporada_no_toca_las_otras_ni_a_otros_usuarios(): void
    {
        $this->fakeSerie();
        $u = $this->usuario();
        $otro = $this->usuario();

        $this->marcar($otro, 'todos', 1);
        $this->marcar($u, 'guardar', 2, [1]);
        $this->marcar($u, 'todos', 1);

        $this->assertSame([1, 2, 3], $this->vistos($u, 1));
        $this->assertSame([1], $this->vistos($u, 2));
        $this->assertSame([1, 2, 3], $this->vistos($otro, 1));
    }

    public function test_una_temporada_que_no_existe_o_los_especiales_dan_404_y_los_datos_invalidos_error(): void
    {
        $this->fakeSerie();
        $u = $this->usuario();

        $this->marcar($u, 'todos', 7)->assertNotFound();
        $this->marcar($u, 'todos', 0)->assertSessionHasErrors('temporada');
        $this->marcar($u, 'borrar', 1)->assertSessionHasErrors('accion');
        $this->assertSame(0, EpisodioVisto::count());
    }

    public function test_al_completar_la_serie_pasa_a_vista_salvo_que_sea_favorita(): void
    {
        $this->fakeSerie();
        $u = $this->usuario();

        $this->marcar($u, 'todos', 1);
        $this->assertNull($u->series()->first());

        $this->marcar($u, 'todos', 2)->assertSessionHas('mensaje', fn ($m) => str_contains($m, 'completado'));
        $this->assertSame('vista', $u->series()->first()->pivot->estado);

        // si es favorita se queda como favorita
        $fav = $this->usuario();
        $this->marcar($fav, 'todos', 1);
        $serie = Serie::where('tmdb_id', 77)->first();
        $fav->series()->attach($serie->id, ['estado' => 'favorito']);
        $this->marcar($fav, 'todos', 2);
        $this->assertSame('favorito', $fav->series()->first()->pivot->estado);
    }

    public function test_la_ficha_muestra_el_progreso_y_el_siguiente_episodio(): void
    {
        $this->fakeSerie();
        $u = $this->usuario();
        $this->marcar($u, 'guardar', 1, [1, 2]);

        $this->actingAs($u)->get(route('ver_detalle_serie', 77))->assertOk()
            ->assertSee('2/5 vistos')->assertSee('40%')
            ->assertSee('Temporada 1 · Episodio 3')
            ->assertSee('2/3 vistos')->assertSee('0/2 vistos')
            ->assertSee('name="accion" value="todos"', false)
            ->assertSee('value="2" checked', false);

        $this->marcar($u, 'todos', 1);
        $this->marcar($u, 'todos', 2);
        $this->actingAs($u)->get(route('ver_detalle_serie', 77))->assertOk()->assertSee('Has visto todos los episodios');
    }

    public function test_la_ficha_de_una_serie_sin_seguimiento_empieza_por_el_primer_episodio(): void
    {
        $this->fakeSerie();

        $this->actingAs($this->usuario())->get(route('ver_detalle_serie', 77))->assertOk()
            ->assertSee('0/5 vistos')->assertSee('Temporada 1 · Episodio 1');
    }

    public function test_no_se_pueden_marcar_episodios_de_una_serie_oculta_siendo_usuario(): void
    {
        $this->fakeSerie();
        ContenidoControl::create(['tipo' => 'serie', 'api_id' => 77, 'visible' => false]);

        $this->marcar($this->usuario(), 'todos', 1)->assertForbidden();
        $this->assertSame(0, EpisodioVisto::count());
    }

    public function test_al_borrar_una_serie_o_un_usuario_se_borran_sus_episodios(): void
    {
        $this->fakeSerie();
        $u = $this->usuario();
        $this->marcar($u, 'todos', 1);

        $this->assertSame(3, EpisodioVisto::count());
        $u->delete();
        $this->assertSame(0, EpisodioVisto::count());
    }

    // ---------- próximos estrenos ----------

    private function fakeEstrenos(): void
    {
        $manana = now()->addDays(3)->toDateString();
        $luego = now()->addMonths(2)->toDateString();

        Http::fake(function (Request $request) use ($manana, $luego) {
            $url = urldecode($request->url());

            return match (true) {
                str_contains($url, 'tmdb.test/3/discover/movie') => Http::response(['results' => [
                    ['id' => 901, 'title' => 'Estreno Lejano', 'poster_path' => '/a.jpg', 'release_date' => $luego, 'overview' => 'Muy lejos'],
                    ['id' => 902, 'title' => 'Estreno Cercano', 'poster_path' => '/b.jpg', 'release_date' => $manana, 'overview' => 'Muy cerca'],
                    ['id' => 903, 'title' => 'Estreno Oculto', 'poster_path' => '/c.jpg', 'release_date' => $manana, 'overview' => 'Oculta'],
                    ['id' => 904, 'title' => 'Estreno Sin Poster', 'poster_path' => null, 'release_date' => $manana, 'overview' => 'Sin foto'],
                    ['id' => 905, 'title' => 'Estreno Ya Pendiente', 'poster_path' => '/e.jpg', 'release_date' => $manana, 'overview' => 'Ya la tengo'],
                ]]),
                str_contains($url, 'tmdb.test/3/discover/tv') => Http::response(['results' => [
                    ['id' => 911, 'name' => 'Serie Futura', 'poster_path' => '/f.jpg', 'first_air_date' => $luego, 'overview' => 'Futura'],
                ]]),
                str_contains($url, 'rawg.test/api/games') => Http::response(['results' => [
                    ['id' => 921, 'name' => 'Juego Futuro', 'background_image' => 'https://media.rawg.io/media/games/x.jpg', 'released' => $luego, 'genres' => [['name' => 'Action'], ['name' => 'RPG']]],
                    ['id' => 922, 'name' => 'Juego Sin Imagen', 'background_image' => null, 'released' => $luego],
                ]]),
                default => Http::response([], 404),
            };
        });
    }

    public function test_los_estrenos_de_peliculas_salen_ordenados_por_fecha_sin_ocultos_ni_sin_poster(): void
    {
        $this->fakeEstrenos();
        ContenidoControl::create(['tipo' => 'pelicula', 'api_id' => 903, 'visible' => false]);

        $this->actingAs($this->usuario())->get(route('estrenos'))->assertOk()
            ->assertSee('Próximos estrenos')
            ->assertSeeInOrder(['Estreno Cercano', 'Estreno Lejano'])
            ->assertDontSee('Estreno Oculto')->assertDontSee('Estreno Sin Poster')
            ->assertSee('href="' . route('ver_detalle_pelicula', 902) . '"', false)
            ->assertSee('name="pelicula_id" value="902"', false)
            ->assertSee('name="volver" value="1"', false);

        Http::assertSent(fn (Request $r) => str_contains(urldecode($r->url()), 'primary_release_date.gte=' . now()->toDateString()));
    }

    public function test_un_estreno_ya_en_pendientes_no_ofrece_el_boton(): void
    {
        $this->fakeEstrenos();
        $u = $this->usuario();
        $peli = Pelicula::create(['tmdb_id' => 905, 'titulo' => 'Estreno Ya Pendiente']);
        $u->peliculas()->attach($peli->id, ['estado' => 'pendiente']);

        $this->actingAs($u)->get(route('estrenos'))->assertOk()
            ->assertSee('En tus pendientes')
            ->assertDontSee('name="pelicula_id" value="905"', false)
            ->assertSee('name="pelicula_id" value="902"', false);
    }

    public function test_los_estrenos_de_series_y_videojuegos_usan_su_formulario_y_enlace(): void
    {
        $this->fakeEstrenos();
        $u = $this->usuario();

        $this->actingAs($u)->get(route('estrenos', ['tipo' => 'series']))->assertOk()
            ->assertSee('Serie Futura')->assertSee('name="serie_id" value="911"', false)
            ->assertSee('href="' . route('ver_detalle_serie', 911) . '"', false)
            ->assertDontSee('Estreno Cercano');
        $this->actingAs($u)->get(route('estrenos', ['tipo' => 'videojuegos']))->assertOk()
            ->assertSee('Juego Futuro')->assertSee('Action · RPG')
            ->assertSee('name="videojuego_id" value="921"', false)
            ->assertDontSee('Juego Sin Imagen');
    }

    public function test_un_tipo_de_estreno_desconocido_vuelve_a_peliculas(): void
    {
        $this->fakeEstrenos();
        $this->actingAs($this->usuario())->get(route('estrenos', ['tipo' => 'cualquiera']))->assertOk()->assertSee('Estreno Cercano');
    }

    public function test_si_la_api_de_estrenos_cae_se_muestra_un_mensaje(): void
    {
        Http::fake(fn () => Http::response([], 500));
        $this->actingAs($this->usuario())->get(route('estrenos'))->assertOk()->assertSee('No hemos encontrado estrenos');
    }

    public function test_el_boton_de_pendientes_de_una_serie_vuelve_atras_cuando_se_le_pide(): void
    {
        Http::fake(fn () => Http::response([
            'id' => 911, 'name' => 'Serie Futura', 'first_air_date' => '2027-01-01', 'genres' => [], 'seasons' => [],
        ]));
        $u = $this->usuario();

        $this->actingAs($u)->from(route('estrenos', ['tipo' => 'series']))
            ->post(route('guardar_estado_serie'), ['serie_id' => 911, 'estado' => 'pendiente', 'volver' => 1])
            ->assertRedirect(route('estrenos', ['tipo' => 'series']));
        $this->assertSame('pendiente', $u->series()->first()->pivot->estado);

        $this->actingAs($u)->post(route('guardar_estado_serie'), ['serie_id' => 911, 'estado' => 'vista'])
            ->assertRedirect(route('ver_detalle_serie', 911));
    }

    public function test_el_menu_tiene_el_enlace_a_estrenos(): void
    {
        $this->fakeEstrenos();

        $this->actingAs($this->usuario())->get(route('estrenos'))->assertSee('href="' . route('estrenos') . '"', false);
    }

    // ---------- estadísticas ----------

    public function test_las_estadisticas_sin_datos_muestran_un_mensaje(): void
    {
        $this->actingAs($this->usuario())->get(route('estadisticas_perfil'))->assertOk()
            ->assertSee('Mis estadísticas')->assertSee('Todavía no tienes nada guardado')
            ->assertDontSee('Tus géneros favoritos');
    }

    public function test_las_estadisticas_calculan_totales_notas_y_generos(): void
    {
        $u = $this->usuario();
        $drama = Genero::create(['nombre' => 'Drama'])->id;
        $accion = Genero::create(['nombre' => 'Acción'])->id;

        $p1 = Pelicula::create(['tmdb_id' => 1, 'titulo' => 'Peli A', 'poster' => '/a.jpg']);
        $p2 = Pelicula::create(['tmdb_id' => 2, 'titulo' => 'Peli B', 'poster' => '/b.jpg']);
        $p3 = Pelicula::create(['tmdb_id' => 3, 'titulo' => 'Peli Pendiente']);
        $p1->generos()->attach([$drama, $accion]);
        $p2->generos()->attach([$drama]);
        $p3->generos()->attach([$accion]);
        $u->peliculas()->attach($p1->id, ['estado' => 'vista', 'puntuacion' => 5]);
        $u->peliculas()->attach($p2->id, ['estado' => 'favorito', 'puntuacion' => 3]);
        $u->peliculas()->attach($p3->id, ['estado' => 'pendiente']);

        $serie = Serie::create(['tmdb_id' => 10, 'titulo' => 'Serie A', 'poster' => '/s.jpg']);
        $u->series()->attach($serie->id, ['estado' => 'vista', 'puntuacion' => 4]);

        $juego = Videojuego::create(['rawg_id' => 20, 'nombre' => 'Juego A', 'poster' => 'https://img.test/j.jpg', 'generos' => ['Action', 'Indie']]);
        $u->videojuegos()->attach($juego->id, ['estado' => 'jugado']);

        EpisodioVisto::create(['user_id' => $u->id, 'serie_id' => $serie->id, 'temporada' => 1, 'episodio' => 1]);

        $estadisticas = app(\App\Services\EstadisticasUsuario::class)->para($u);

        $totales = collect($estadisticas['totales'])->pluck('valor', 'texto');
        $this->assertSame(2, $totales['películas vistas']);          // vista + favorito
        $this->assertSame(1, $totales['series vistas']);
        $this->assertSame(1, $totales['videojuegos jugados']);
        $this->assertSame(1, $totales['episodios vistos']);
        $this->assertSame(1, $totales['pendientes']);
        $this->assertSame(1, $totales['favoritos']);

        $this->assertSame(4.0, $estadisticas['notaMedia']);          // (5 + 3 + 4) / 3
        $this->assertSame(3, $estadisticas['totalNotas']);
        $this->assertSame([1, 1, 1, 0, 0], collect($estadisticas['notas'])->pluck('cantidad')->all());

        // géneros solo de lo visto/jugado; los de RAWG se traducen; "Peli Pendiente" no cuenta
        $generos = collect($estadisticas['generos'])->pluck('cantidad', 'nombre');
        $this->assertSame(2, $generos['Drama']);
        $this->assertSame(2, $generos['Acción']);                    // 1 película + 1 juego (Action)
        $this->assertSame(1, $generos['Indie']);
        $this->assertCount(12, $estadisticas['meses']);
    }

    public function test_la_pagina_de_estadisticas_pinta_los_datos_y_los_mejor_puntuados(): void
    {
        $u = $this->usuario();
        $peli = Pelicula::create(['tmdb_id' => 1, 'titulo' => 'Peli Cinco', 'poster' => '/a.jpg']);
        $u->peliculas()->attach($peli->id, ['estado' => 'vista', 'puntuacion' => 5]);

        $this->actingAs($u)->get(route('estadisticas_perfil'))->assertOk()
            ->assertSee('Tus puntuaciones')->assertSee('5.0')->assertSee('en 1 título puntuado')
            ->assertSee('Lo que mejor has puntuado')->assertSee('Peli Cinco')
            ->assertSee('href="' . route('ver_detalle_pelicula', 1) . '"', false)
            ->assertSee('Tu actividad en los últimos 12 meses');
    }

    public function test_las_estadisticas_son_solo_del_propio_usuario_y_piden_login(): void
    {
        $otro = $this->usuario();
        $peli = Pelicula::create(['tmdb_id' => 1, 'titulo' => 'Peli Ajena', 'poster' => '/a.jpg']);
        $otro->peliculas()->attach($peli->id, ['estado' => 'vista', 'puntuacion' => 5]);

        $this->actingAs($this->usuario())->get(route('estadisticas_perfil'))->assertOk()->assertDontSee('Peli Ajena');

        auth()->logout();
        $this->get(route('estadisticas_perfil'))->assertRedirect(route('login'));
    }

    public function test_el_perfil_enlaza_a_las_estadisticas(): void
    {
        $this->actingAs($this->usuario())->get(route('perfil_usuario'))->assertOk()
            ->assertSee('href="' . route('estadisticas_perfil') . '"', false);
    }

    // ---------- seguir viendo y actividad reciente del perfil ----------

    public function test_el_perfil_sin_actividad_no_muestra_esas_secciones(): void
    {
        $this->actingAs($this->usuario())->get(route('perfil_usuario'))->assertOk()
            ->assertDontSee('Seguir viendo')->assertDontSee('Actividad reciente');
    }

    public function test_seguir_viendo_muestra_la_serie_a_medias_con_su_progreso_y_el_siguiente(): void
    {
        $this->fakeSerie();
        $u = $this->usuario();
        $this->marcar($u, 'guardar', 1, [1, 2]);

        $this->actingAs($u)->get(route('perfil_usuario'))->assertOk()
            ->assertSee('Seguir viendo')->assertSee('Serie Uno')
            ->assertSee('Siguiente: T1 · E3')->assertSee('2/5 vistos')
            ->assertSee('href="' . route('ver_detalle_serie', 77) . '"', false);
    }

    public function test_seguir_viendo_no_incluye_series_terminadas_ni_de_otros_usuarios(): void
    {
        $this->fakeSerie();
        $u = $this->usuario();
        $otro = $this->usuario();
        $this->marcar($otro, 'guardar', 1, [1]);
        $this->marcar($u, 'todos', 1);
        $this->marcar($u, 'todos', 2);

        $this->actingAs($u)->get(route('perfil_usuario'))->assertOk()->assertDontSee('Seguir viendo');
        $this->actingAs($otro)->get(route('perfil_usuario'))->assertOk()->assertSee('Seguir viendo');
    }

    public function test_la_actividad_reciente_mezcla_titulos_resenas_y_episodios_ordenados(): void
    {
        $this->fakeSerie();
        $u = $this->usuario();
        $peli = Pelicula::create(['tmdb_id' => 5, 'titulo' => 'Peli Actividad', 'poster' => '/p.jpg']);
        $u->peliculas()->attach($peli->id, ['estado' => 'vista', 'puntuacion' => 4]);
        $this->marcar($u, 'guardar', 1, [1, 2]);
        \App\Models\ResenaPelicula::create(['user_id' => $u->id, 'pelicula_id' => $peli->id, 'contenido' => 'Buena', 'aprobada' => false]);

        $this->actingAs($u)->get(route('perfil_usuario'))->assertOk()
            ->assertSee('Actividad reciente')
            ->assertSee('Marcaste como vista')->assertSee('Peli Actividad')->assertSee('4★')
            ->assertSee('Reseñaste')->assertSee('pendiente de aprobación')
            ->assertSee('Viste 2 episodios de');
    }
}
