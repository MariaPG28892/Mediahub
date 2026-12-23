@extends('layouts.app')

@section('title', 'Mis reseñas')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-secciones.css') }}">
@endsection

@section('content')
    @include('resena._listado', [
        'titulo' => 'Mis reseñas de series',
        'plural' => 'series',
        'eliminarRoute' => 'eliminar_resena_serie',
        'datos' => fn ($r) => [
            'titulo' => $r->serie?->titulo ?? 'Serie eliminada',
            'poster' => $r->serie?->poster ? 'https://image.tmdb.org/t/p/w500' . $r->serie->poster : null,
            'ficha' => $r->serie ? route('ver_detalle_serie', $r->serie->tmdb_id) : null,
        ],
    ])
@endsection
