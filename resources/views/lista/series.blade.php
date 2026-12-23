@extends('layouts.app')

@section('title', 'Mis listas de series')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    @include('lista._listado', [
        'items' => $series,
        'cfg' => [
            'titulo' => 'Mis listas de series',
            'modulo' => 'series',
            'tipo_lista' => 'serie',
            'relacion' => 'series',
            'singular' => 'serie',
            'plural' => 'series',
            'este' => 'esta serie',
            'vacio' => 'No hay series en esta sección.',
            'ruta_detalle' => 'ver_detalle_serie',
            'ruta_explorar' => 'inicio_series',
            'id_externo' => 'tmdb_id',
            'nombre' => 'titulo',
            'poster' => fn ($s) => $s->poster ? 'https://image.tmdb.org/t/p/w500' . $s->poster : asset('images/no-poster.png'),
            'estados' => ['pendientes' => 'Pendientes', 'vistas' => 'Vistas', 'favoritos' => 'Favoritas', 'puntuadas' => 'Puntuadas'],
            'conteo' => ['pendientes' => 'pendientes', 'vistas' => 'vistas', 'favoritos' => 'favoritos', 'puntuadas' => 'puntuadas'],
            'titulos' => ['pendientes' => 'Series pendientes', 'vistas' => 'Series vistas', 'favoritos' => 'Series favoritas', 'puntuadas' => 'Series puntuadas'],
        ],
    ])
@endsection
