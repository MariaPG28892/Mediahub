<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AvisoController;
use App\Http\Controllers\CatalogoGestionController;
use App\Http\Controllers\HistorialUsuarioController;
use App\Http\Controllers\PalabraProhibidaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\EstrenosController;
use App\Http\Controllers\GestorController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\ListaController;
use App\Http\Controllers\PeliculaController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\ResenaPeliculaController;
use App\Http\Controllers\ResenaSerieController;
use App\Http\Controllers\SerieController;
use App\Http\Controllers\ResenaVideojuegoController;
use App\Http\Controllers\VideojuegoController;
use App\Http\Controllers\VotoResenaController;
use App\Http\Controllers\PerfilPublicoController;
use App\Http\Controllers\SeguidorController;
use App\Http\Controllers\UsuariosController;
use App\Http\Controllers\DenunciaResenaController;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

    /*No autenticados*/
    // Redirigir raíz al login
    Route::get('/', function () {
        return redirect()->route('login');
    });
    Route::get('/login', [LoginController::class, 'mostrarLogin'])->name('login');
    Route::view('/registro', 'login.registro')->name('registro');
    Route::post('/validar-registro', [LoginController::class, 'register'])->name('validar_registro');
    Route::post('/iniciar-sesion', [LoginController::class, 'login'])->name('iniciar_sesion');


    /* Administrador*/
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin', [AdminController::class, 'index'])->name('admin_index');
        Route::get('/admin/datos-usuarios', [AdminController::class, 'indexDataTable'])->name('admin_index_data_table');
        Route::get('/admin/usuarios', [AdminController::class, 'usuarios'])->name('admin_usuarios');
        Route::post('/admin/usuarios/{id}/rol', [AdminController::class, 'cambiarRol'])->name('admin_cambiar_rol');
        Route::post('/admin/usuarios/{id}/bloquear', [AdminController::class, 'bloquear'])->name('admin_bloquear');
        Route::post('/admin/usuarios/{id}/desbloquear', [AdminController::class, 'desbloquear'])->name('admin_desbloquear');
        Route::delete('/admin/usuarios/{id}', [AdminController::class, 'eliminar'])->name('admin_eliminar');
        Route::get('/admin/exportar/usuarios', [AdminController::class, 'exportarUsuarios'])->middleware('throttle:10,1')->name('admin_exportar_usuarios');
        Route::get('/admin/exportar/resenas', [AdminController::class, 'exportarResenas'])->middleware('throttle:10,1')->name('admin_exportar_resenas');
        Route::get('/admin/exportar/registro', [AdminController::class, 'exportarRegistro'])->middleware('throttle:10,1')->name('admin_exportar_registro');
        Route::get('/admin/registro', [AdminController::class, 'registro'])->name('admin_registro');
        Route::get('/admin/palabras-prohibidas', [PalabraProhibidaController::class, 'index'])->name('admin_palabras');
        Route::post('/admin/palabras-prohibidas', [PalabraProhibidaController::class, 'guardar'])->middleware('throttle:30,1')->name('admin_palabras_guardar');
        Route::delete('/admin/palabras-prohibidas/{id}', [PalabraProhibidaController::class, 'eliminar'])->whereNumber('id')->name('admin_palabras_eliminar');
        Route::get('/admin/usuarios/buscar', [AdminController::class, 'buscarUsuarios'])->name('admin_buscar_usuarios');
        Route::get('/admin/gestionar-resena/peliculas', [GestorController::class, 'peliculas'])->name('admin_peliculas');
        Route::get('/admin/gestionar-resena/series', [GestorController::class, 'series'])->name('admin_series');
        Route::get('/admin/gestionar-resena/videojuegos', [GestorController::class, 'videojuegos'])->name('admin_videojuegos');
    });

    /* Gestor */
    Route::middleware('role:gestor')->group(function () {
        
        Route::get('/gestor', [GestorController::class, 'index'])->name('gestor_index');
        Route::get('gestionar-resena/peliculas', [GestorController::class, 'peliculas'])->name('gestor_peliculas');
        Route::get('gestionar-resena/series', [GestorController::class, 'series'])->name('gestor_series');
        Route::get('gestionar-resena/videojuegos', [GestorController::class, 'videojuegos'])->name('gestor_videojuegos');
        
        Route::get('/gestor/usuarios', [GestorController::class, 'usuarios'])->name('gestor_usuarios');
        Route::post('/gestor/bloquear-usuario/{id}', [GestorController::class, 'bloquearUsuario'])->name('gestor_bloquear_usuario');
        Route::post('/gestor/desbloquear-usuario/{id}', [GestorController::class, 'desbloquearUsuario'])->name('gestor_desbloquear_usuario');
    });

    /* Usuarios autenticados */
    Route::middleware(['auth'])->group(function () {

        //INICIO
        Route::get('/inicio', [InicioController::class, 'index'])->name('inicio');

        //AVISOS DE MODERACIÓN
        Route::get('/avisos', [AvisoController::class, 'index'])->name('avisos');
        Route::delete('/avisos', [AvisoController::class, 'vaciar'])->middleware('throttle:10,1')->name('avisos_vaciar');

        //PERFIL
        Route::get('/perfil', [PerfilController::class, 'index'])->name('perfil_usuario');
        Route::get('/usuarios/{id}', [PerfilPublicoController::class, 'mostrar'])->whereNumber('id')->name('perfil_publico');
        Route::get('/usuarios', [UsuariosController::class, 'index'])->name('usuarios_buscar');
        Route::post('/usuarios/{id}/seguir', [SeguidorController::class, 'seguir'])->whereNumber('id')->middleware('throttle:30,1')->name('seguir_usuario');
        Route::delete('/usuarios/{id}/seguir', [SeguidorController::class, 'dejarDeSeguir'])->whereNumber('id')->middleware('throttle:30,1')->name('dejar_seguir_usuario');
        Route::get('/perfil/editar', [PerfilController::class, 'editar'])->name('editar_perfil');
        Route::put('/perfil/actualizar', [PerfilController::class, 'actualizar'])->name('actualizar_perfil');
        Route::get('/recomendaciones', [PerfilController::class, 'recomendaciones'])->name('recomendaciones');
        Route::put('/perfil/meta', [PerfilController::class, 'guardarMeta'])->name('guardar_meta');
        Route::get('/perfil/logros', [PerfilController::class, 'logros'])->name('logros_perfil');
        Route::put('/perfil/contrasena', [PerfilController::class, 'cambiarContrasena'])->middleware('throttle:6,1')->name('cambiar_contrasena');
        Route::get('/perfil/exportar-datos', [PerfilController::class, 'exportarDatos'])->middleware('throttle:5,1')->name('exportar_datos');
        Route::get('/perfil/estadisticas', [PerfilController::class, 'estadisticas'])->name('estadisticas_perfil');
        Route::get('/proximos-estrenos', [EstrenosController::class, 'index'])->name('estrenos');
        Route::delete('/perfil/eliminar-cuenta', [PerfilController::class, 'eliminarCuenta'])->name('perfil_eliminar');

        //PELICULAS
        Route::get('/inicio-peliculas', [PeliculaController::class, 'index'])->name('inicio_peliculas');
        Route::get('/peliculas/{id}', [PeliculaController::class, 'verDetallesPelicula'])->name('ver_detalle_pelicula');
        Route::post('/pelicula/estado', [PeliculaController::class, 'guardarEstadoPelicula'])->name('guardar_estado_pelicula');
        Route::post('/pelicula/rating', [PeliculaController::class, 'guardarRating'])->name('guardar_rating');
        Route::get('/pelicula/buscar', [PeliculaController::class, 'buscarPelicula'])->name('buscar_pelicula');
        Route::get('/peliculas/genero/{genero}', [PeliculaController::class, 'filtrarPorGenero'])->name('peliculas_genero');
        Route::post('/pelicula/lista', [PeliculaController::class, 'guardarEnLista'])->name('guardar_en_lista');

        //SERIES
        Route::get('/series', [SerieController::class, 'index'])->name('inicio_series');
        Route::get('/series/detalle/{id}', [SerieController::class, 'verDetallesSerie'])->name('ver_detalle_serie');
        Route::post('/serie/estado', [SerieController::class, 'guardarEstadoSerie'])->name('guardar_estado_serie');
        Route::post('/series/{id}/episodios', [SerieController::class, 'guardarEpisodios'])->whereNumber('id')->name('guardar_episodios_serie');
        Route::post('/serie/rating', [SerieController::class, 'guardarRatingSerie'])->name('guardar_rating_serie');
        Route::get('/series/buscar', [SerieController::class, 'buscarSerie'])->name('buscar_serie');
        Route::get('/series/genero/{genero}', [SerieController::class, 'filtrarPorGenero'])->name('series_genero');
        Route::post('/series/listas/guardar', [SerieController::class, 'guardarSerieEnLista'])->name('serie_guardar_lista');
        Route::get('/recomendaciones-serie', [SerieController::class, 'recomendaciones'])->name('recomendaciones_series');

        //VIDEOJUEGOS
        Route::get('/videojuegos', [VideojuegoController::class, 'index'])->name('inicio_videojuegos');
        Route::get('/videojuegos/buscar', [VideojuegoController::class, 'buscarVideojuego'])->name('buscar_videojuego');
        Route::get('/videojuegos/genero/{genero}', [VideojuegoController::class, 'filtrarPorGenero'])->name('videojuegos_genero');
        Route::get('/juego/{id}', [VideojuegoController::class, 'verDetallesJuego'])->name('ver_detalle_videojuego');
        Route::post('/videojuegos/estado', [VideojuegoController::class, 'guardarEstadoVideojuego'])->name('guardar_estado_videojuego');
        Route::post('/videojuego/listas/guardar', [VideojuegoController::class, 'guardarVideojuegoEnLista'])->name('videojuego_guardar_lista');
        Route::post('/videojuegos/rating', [VideojuegoController::class, 'guardarRatingVideojuego'])->name('guardar_rating_videojuego');

        //VOTO "ÚTIL" A UNA RESEÑA
        Route::post('/resenas/{tipo}/{id}/denunciar', [DenunciaResenaController::class, 'guardar'])->middleware('throttle:10,1')->whereIn('tipo', ['pelicula', 'serie', 'videojuego'])->whereNumber('id')->name('denunciar_resena');
        Route::post('/resenas/{tipo}/{id}/util', [VotoResenaController::class, 'alternar'])->whereIn('tipo', ['pelicula', 'serie', 'videojuego'])->whereNumber('id')->name('votar_resena');

        //RESEÑA-PELICULA
        Route::post('/pelicula/resena-pelicula', [ResenaPeliculaController::class, 'guardarResena'])->name('guardar_resena');
        Route::get('/mis-resenas/peliculas', [ResenaPeliculaController::class, 'index'])->name('index_resena');
        Route::delete('/resenas/{id}', [ResenaPeliculaController::class, 'eliminarResena'])->name('eliminar_resena');
        Route::put('/resenas/{id}', [ResenaPeliculaController::class, 'actualizarResena'])->name('actualizar_resena');

        //RESEÑA-SERIES
        Route::post('/resena-serie', [ResenaSerieController::class, 'guardarResenaSerie'])->name('guardar_resena_serie');
        Route::get('/mis-resenas/series', [ResenaSerieController::class, 'index'])->name('index_resena_serie');
        Route::delete('/resena-serie/{id}', [ResenaSerieController::class, 'eliminarResena'])->name('eliminar_resena_serie');
        Route::put('/resena-serie/{id}', [ResenaSerieController::class, 'actualizarResena'])->name('actualizar_resena_serie');

        //RESEÑA-VIDEOJUEGOS
        Route::post('/videojuegos/resena', [ResenaVideojuegoController::class, 'guardarResenaVideojuego'])->name('guardar_resena_videojuego');
        Route::get('/mis-resenas/videojuegos', [ResenaVideojuegoController::class, 'index'])->name('index_videojuegos_resena');
        Route::delete('/resena-videojuego/{id}', [ResenaVideojuegoController::class, 'eliminarResenaVideojuego'])->name('eliminar_resena_videojuego');
        Route::put('/resena-videojuego/{id}', [ResenaVideojuegoController::class, 'actualizarResena'])->name('actualizar_resena_videojuego');

        //LISTAS
        Route::get('/mis-listas/peliculas', [ListaController::class, 'index'])->name('lista_index');
        Route::get('/mis-listas/series', [ListaController::class, 'indexSeries'])->name('lista_series_index');
        Route::get('/mis-listas/videojuegos', [ListaController::class, 'indexVideojuegos'])->name('lista_videojuegos_index');
        Route::post('/mis-listas', [ListaController::class, 'crearLista'])->name('crear_lista');
        Route::delete('/lista/{lista}/{tipo}/{id}', [ListaController::class, 'editarLista'])->name('editar_lista');
        Route::delete('/listas/{lista}', [ListaController::class, 'eliminarLista'])->name('eliminar_lista');
        Route::patch('/listas/{lista}/visibilidad', [ListaController::class, 'cambiarVisibilidad'])->whereNumber('lista')->name('lista_visibilidad');

    });

    /*Rutas para admin y gestor compartidas*/
    Route::middleware(['auth', 'role:admin|gestor'])->group(function () {

        // PELÍCULAS
        Route::post('/peliculas/ocultar', [PeliculaController::class, 'ocultarPelicula'])->name('pelicula_ocultar');
        Route::post('/peliculas/mostrar', [PeliculaController::class, 'mostrarPelicula'])->name('pelicula_mostrar');

        // SERIES
        Route::post('/gestor/serie/ocultar', [SerieController::class, 'ocultarSerie'])->name('serie_ocultar');
        Route::post('/gestor/serie/mostrar', [SerieController::class, 'mostrarSerie'])->name('serie_mostrar');

        // VIDEOJUEGOS
        Route::post('/gestor/videojuego/ocultar', [VideojuegoController::class, 'ocultarVideojuego'])->name('videojuego_ocultar');
        Route::post('/gestor/videojuego/mostrar', [VideojuegoController::class, 'mostrarVideojuego'])->name('videojuego_mostrar');

        //CONTENIDO OCULTO
        Route::post('/gestor/resenas/{tipo}/{id}/aprobar', [GestorController::class, 'aprobar'])->whereIn('tipo', ['peliculas', 'series', 'videojuegos'])->name('aprobar_resenas');
        Route::post('/gestor/resenas/{tipo}/masivo', [GestorController::class, 'masivo'])->whereIn('tipo', ['peliculas', 'series', 'videojuegos'])->name('resenas_masivo');
        Route::delete('/gestor/resenas/{tipo}/{id}', [GestorController::class, 'eliminar'])->whereIn('tipo', ['peliculas', 'series', 'videojuegos'])->name('eliminar_resenas_gestor');
        Route::get('/denuncias', [DenunciaResenaController::class, 'index'])->name('denuncias_index');
        Route::post('/denuncias/{tipo}/{id}/descartar', [DenunciaResenaController::class, 'descartar'])->whereIn('tipo', ['pelicula', 'serie', 'videojuego'])->whereNumber('id')->name('denuncias_descartar');
        Route::delete('/denuncias/{tipo}/{id}/resena', [DenunciaResenaController::class, 'eliminarResena'])->whereIn('tipo', ['pelicula', 'serie', 'videojuego'])->whereNumber('id')->name('denuncias_eliminar');
        Route::get('/contenido-oculto', [GestorController::class, 'contenidoOculto'])->name('contenido_oculto');
        Route::get('/panel/catalogo', [CatalogoGestionController::class, 'index'])->name('catalogo_gestion');
        Route::get('/panel/usuarios/{id}/historial', [HistorialUsuarioController::class, 'mostrar'])->whereNumber('id')->name('usuario_historial');
        Route::post('/contenido/mostrar', [GestorController::class, 'mostrarContenido'])->name('contenido_mostrar');
    });

    /*logout*/
    Route::post('/logout', [LoginController::class, 'logout'])->name('cerrar_sesion');