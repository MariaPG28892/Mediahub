@extends('layouts.app')

@section('title', 'Mediahub')
@section('tiene_h1', '1')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-secciones.css') }}">
@endsection

@section('content')
    {{-- PORTADA --}}
    <header class="inicio-hero">
        <p class="inicio-eyebrow">Tu biblioteca de entretenimiento</p>
        <h1>Descubre tu próxima obsesión</h1>
        <p class="inicio-lema">Películas, series y videojuegos en un solo sitio. Guarda lo que quieres ver, puntúa y cuenta qué te ha parecido.</p>
    </header>

    <div class="arcade-selector">
        {{-- Peliculas --}}
        <a href="{{route('inicio_peliculas')}}" class="arcade-opcion arcade-peliculas">
            <div class="arcade-categoria"></div>
            <img src="{{Storage::url('pelicula.png')}}" alt="">
            <h2>Películas</h2>
            <p class="arcade-desc">Estrenos, clásicos y lo más votado.</p>
            <span class="arcade-cta">Explorar <span aria-hidden="true">→</span></span>
        </a>
        {{-- Series --}}
        <a href="{{route('inicio_series')}}" class="arcade-opcion arcade-series">
            <div class="arcade-categoria"></div>
            <img src="{{Storage::url('series.png')}}" alt="">
            <h2>Series</h2>
            <p class="arcade-desc">Tu próxima maratón empieza aquí.</p>
            <span class="arcade-cta">Explorar <span aria-hidden="true">→</span></span>
        </a>
        {{-- Videojuegos --}}
        <a href="{{route('inicio_videojuegos')}}" class="arcade-opcion arcade-videojuegos">
            <div class="arcade-categoria"></div>
            <img src="{{ Storage::url('mando.png') }}" alt="">
            <h2>Videojuegos</h2>
            <p class="arcade-desc">Los juegos del momento y los de siempre.</p>
            <span class="arcade-cta">Explorar <span aria-hidden="true">→</span></span>
        </a>
    </div>
@endsection