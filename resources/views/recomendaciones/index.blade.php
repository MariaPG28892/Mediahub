@extends('layouts.app')

@section('title', 'Recomendaciones')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    <div class="perfil-container">
        {{--Header --}}
        <div class="cabecera-seccion">
            <h2 class="lista-titulo">
                Recomendaciones
            </h2>
            <a href="{{ route('perfil_usuario') }}" class="btn-editar">
                Volver al perfil
            </a>
        </div>

        {{-- PELÍCULAS --}}
        <div class="cabecera-seccion">
            <h3 class="reco-titulo reco-cian">
                Películas recomendadas para ti
            </h3>
        </div>

        <div class="grid-peliculas">
            @forelse($recomendadas as $p)
                <a href="{{ route('ver_detalle_pelicula', $p->tmdb_id) }}" class="card-link">
                    <div class="card">
                        <img alt="Póster de {{ $p->titulo }}" loading="lazy" src="{{ $p->poster_url ?? '' }}">
                        <span>{{ $p->titulo }}</span>
                        <div class="card-recomendados reco-cian">
                            <i class="fas fa-star"></i> {{ $p->rating }}
                        </div>
                    </div>
                </a>
                @empty
                <p class="lista-vacia">
                    No hay recomendaciones de películas.
                </p>
            @endforelse
        </div>

        {{-- SERIES --}}
        <div class="cabecera-seccion">
            <h3 class="reco-titulo reco-magenta">
                Series recomendadas para ti
            </h3>
        </div>
        <div class="grid-peliculas">

            @forelse($seriesRecomendadas as $s)
                <a href="{{ route('ver_detalle_serie', $s->tmdb_id) }}" class="card-link">
                    <div class="card">
                        <img alt="Póster de {{ $s->titulo }}" loading="lazy" src="https://image.tmdb.org/t/p/w500{{ $s->poster }}">
                        <span>{{ $s->titulo }}</span>
                        <div class="card-recomendados reco-magenta">
                            <i class="fas fa-star"></i> {{ $s->rating }}
                        </div>
                    </div>
                </a>
                @empty
                <p class="lista-vacia">
                    No hay recomendaciones de series disponibles.
                </p>
            @endforelse
        </div>

        {{-- VIDEOJUEGOS--}}
        <div class="cabecera-seccion">
            <h3 class="reco-titulo reco-verde">
                Videojuegos recomendados para ti
            </h3>
        </div>

        <div class="grid-peliculas">

            @forelse($videojuegosRecomendados as $v)
                <a href="{{ route('ver_detalle_videojuego', $v->rawg_id) }}" class="card-link">
                    <div class="card">
                        <img alt="Imagen de {{ $v->nombre }}" loading="lazy" src="{{ $v->poster ?? asset('images/no-poster.png') }}">
                        <span>{{ $v->nombre }}</span>
                        <div class="card-recomendados reco-verde">
                            <i class="fas fa-star"></i> {{ $v->rating }}
                        </div>
                    </div>
                </a>
                @empty
                <p class="lista-vacia">
                    No hay recomendaciones de videojuegos.
                </p>
            @endforelse
        </div>
    </div>
@endsection