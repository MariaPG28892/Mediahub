@extends('layouts.app')

@section('title', 'Mis listas de películas')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    @include('lista._listado', [
        'items' => $peliculas,
        'cfg' => [
            'titulo' => 'Mis listas de películas',
            'modulo' => 'peliculas',
            'tipo_lista' => 'pelicula',
            'relacion' => 'peliculas',
            'singular' => 'película',
            'plural' => 'películas',
            'este' => 'esta película',
            'vacio' => 'No hay películas en esta sección.',
            'ruta_detalle' => 'ver_detalle_pelicula',
            'ruta_explorar' => 'inicio_peliculas',
            'id_externo' => 'tmdb_id',
            'nombre' => 'titulo',
            'poster' => fn ($p) => $p->poster_url,
            'estados' => ['pendientes' => 'Pendientes', 'vistas' => 'Vistas', 'favoritos' => 'Favoritas', 'puntuadas' => 'Puntuadas'],
            'conteo' => ['pendientes' => 'pendientes', 'vistas' => 'vistas', 'favoritos' => 'favoritos', 'puntuadas' => 'puntuadas'],
            'titulos' => ['pendientes' => 'Películas pendientes', 'vistas' => 'Películas vistas', 'favoritos' => 'Películas favoritas', 'puntuadas' => 'Películas puntuadas'],
        ],
    ])
@endsection
