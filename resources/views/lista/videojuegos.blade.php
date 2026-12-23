@extends('layouts.app')

@section('title', 'Mis listas de videojuegos')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    @include('lista._listado', [
        'items' => $videojuegos,
        'cfg' => [
            'titulo' => 'Mis listas de videojuegos',
            'modulo' => 'videojuegos',
            'tipo_lista' => 'videojuego',
            'relacion' => 'videojuegos',
            'singular' => 'videojuego',
            'plural' => 'videojuegos',
            'este' => 'este videojuego',
            'vacio' => 'No hay videojuegos en esta sección.',
            'ruta_detalle' => 'ver_detalle_videojuego',
            'ruta_explorar' => 'inicio_videojuegos',
            'id_externo' => 'rawg_id',
            'nombre' => 'nombre',
            'poster' => fn ($v) => $v->poster ?? asset('images/no-poster.png'),
            'estados' => ['pendientes' => 'Pendientes', 'jugados' => 'Jugados', 'favoritos' => 'Favoritos', 'puntuados' => 'Puntuados'],
            'conteo' => ['pendientes' => 'pendientes', 'jugados' => 'jugados', 'favoritos' => 'favoritos', 'puntuados' => 'puntuadas'],
            'titulos' => ['pendientes' => 'Videojuegos pendientes', 'jugados' => 'Videojuegos jugados', 'favoritos' => 'Videojuegos favoritos', 'puntuados' => 'Videojuegos puntuados'],
        ],
    ])
@endsection
