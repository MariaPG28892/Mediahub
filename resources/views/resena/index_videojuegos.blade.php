@extends('layouts.app')

@section('title', 'Mis reseñas')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-secciones.css') }}">
@endsection

@section('content')
    @include('resena._listado', [
        'titulo' => 'Mis reseñas de videojuegos',
        'plural' => 'videojuegos',
        'eliminarRoute' => 'eliminar_resena_videojuego',
        'datos' => fn ($r) => [
            'titulo' => $r->videojuego?->nombre ?? 'Videojuego eliminado',
            'poster' => $r->videojuego?->poster,
            'ficha' => $r->videojuego ? route('ver_detalle_videojuego', $r->videojuego->rawg_id) : null,
        ],
    ])
@endsection
