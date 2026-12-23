@extends('layouts.app')

@section('title', 'Mediahub')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-secciones.css') }}">
@endsection

@section('content')
   <div class="arcade-selector">
        {{-- Peliculas --}}
        <a href="{{route('inicio_peliculas')}}" class="arcade-opcion">
            <div class="arcade-categoria"></div>
            <img src="{{Storage::url('pelicula.png')}}" alt="">
            <h2>Películas</h2>
        </a>
        {{-- Series --}}
        <a href="{{route('inicio_series')}}" class="arcade-opcion">
            <div class="arcade-categoria"></div>
            <img src="{{Storage::url('series.png')}}" alt="">
            <h2>Series</h2>
        </a>
        {{-- Videojuegos --}}
        <a href="{{route('inicio_videojuegos')}}" class="arcade-opcion">
            <div class="arcade-categoria"></div>
            <img src="{{ Storage::url('mando.png') }}" alt="">
            <h2>Videojuegos</h2>
        </a>
    </div>
@endsection