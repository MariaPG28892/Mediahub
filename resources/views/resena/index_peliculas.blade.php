@extends('layouts.app')

@section('title', 'Mis reseñas')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-secciones.css') }}">
@endsection

@section('content')
    @include('resena._listado', [
        'titulo' => 'Mis reseñas de películas',
        'plural' => 'películas',
        'eliminarRoute' => 'eliminar_resena',
        'datos' => fn ($r) => [
            'titulo' => $r->pelicula?->titulo ?? 'Película eliminada',
            'poster' => $r->pelicula?->poster_url,
            'ficha' => $r->pelicula ? route('ver_detalle_pelicula', $r->pelicula->tmdb_id) : null,
        ],
    ])
@endsection
