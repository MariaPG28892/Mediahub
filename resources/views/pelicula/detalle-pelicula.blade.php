@extends('layouts.app')

@section('title', 'Detalle Película')
@section('tiene_h1', '1')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-secciones.css') }}">
@endsection

@section('content')
    <div class="detalle-media-container">
        @if(Auth::user()->role === 'gestor' || Auth::user()->role === 'admin')
                @if($oculta)
                    {{-- MOSTRAR --}}
                    <form method="POST" action="{{ route('pelicula_mostrar') }}">
                        @csrf
                        <input type="hidden" name="pelicula_id" value="{{ $pelicula['id'] }}">
                        <button class="gestor-boton">
                            Mostrar
                        </button>
                    </form>
                @else
                    {{-- OCULTAR --}}
                    <form method="POST" action="{{ route('pelicula_ocultar') }}">
                        @csrf
                        <input type="hidden" name="pelicula_id" value="{{ $pelicula['id'] }}">
                        <button class="gestor-boton">
                            Ocultar
                        </button>
                    </form>
                @endif
            @endif
        @include('layouts.cabecera-detalle', [
            'trailer' => $trailer ?? null,
            'titulo' => $pelicula['title'],
            'fondo' => !empty($pelicula['backdrop_path']) ? 'https://image.tmdb.org/t/p/w1280' . $pelicula['backdrop_path'] : null,
            'fecha' => $pelicula['release_date'] ?? null,
            'nota' => $pelicula['vote_average'] ?? 0,
            'notaMax' => 10,
            'generos' => ($peliculaBD && $peliculaBD->generos->count())
                ? $peliculaBD->generos->pluck('nombre')->all()
                : collect($pelicula['genres'] ?? [])->pluck('name')->all(),
            'datos' => [!empty($pelicula['runtime']) ? $pelicula['runtime'] . ' min' : null],
        ])
        <div class="detalle-media-layout">
            {{--IZQUIERDA--}}
            <div class="detalle-media-izquierda">
                <div class="detalle-media-poster">
                    <img alt="Póster de {{ $pelicula['title'] ?? 'la película' }}" src="https://image.tmdb.org/t/p/w500{{ $pelicula['poster_path'] }}">
                </div>
                {{-- ESTADOS --}}
                <div class="detalle-media-actions">
                    <form method="POST" action="{{ route('guardar_estado_pelicula') }}">
                        @csrf
                        <input type="hidden" name="pelicula_id" value="{{ $pelicula['id'] }}">

                        <button class="detalle-media-btn {{ ($estado ?? null) == 'pendiente' ? 'active' : '' }}" name="estado" value="pendiente">
                            <i class="fas fa-bookmark"></i> Pendiente
                        </button>

                        <button class="detalle-media-btn {{ ($estado ?? null) == 'vista' ? 'active' : '' }}" name="estado" value="vista">
                            <i class="fas fa-check"></i> Vista
                        </button>

                        <button class="detalle-media-btn {{ ($estado ?? null) == 'favorito' ? 'active' : '' }}" name="estado" value="favorito">
                            <i class="fas fa-heart"></i> Favorito
                        </button>
                    </form>
                </div>
            </div>

            {{--DERECHA--}}
            <div class="detalle-media-right">
                <div class="detalle-media-box">
                    {{-- SINOPSIS --}}
                    <p class="detalle-media-label">Sinopsis</p>
                    <p class="detalle-media-text">{{ $pelicula['overview'] }}</p>
                    @include('layouts.ficha-datos', ['items' => $equipo + $datos])
                    @include('layouts.donde-ver', ['proveedores' => $proveedores ?? null])
                    {{--PUNTUACIÓN Y AÑADIR A LISTA--}}
                    <div class="detalle-media-rating-grid">
                        {{--PUNTUACIÓN--}}
                        <div class="detalle-media-rating-box">
                            <p class="detalle-media-label">Tu puntuación</p>
                            <form method="POST" action="{{ route('guardar_rating') }}">
                                @csrf
                                <input type="hidden" name="pelicula_id" value="{{ $pelicula['id'] }}">
                                <div class="detalle-media-estrellas">
                                    @for ($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="star{{ $i }}" name="puntuacion" value="{{ $i }}"
                                            {{ (int)$puntuacion === $i ? 'checked' : '' }}>
                                        <label for="star{{ $i }}"><i class="fas fa-star"></i></label>
                                    @endfor
                                </div>
                                <button class="detalle-media-btn-primary">
                                    Guardar puntuación
                                </button>
                            </form>
                        </div>
                        {{--AÑADIR A LISTA --}}
                        <div class="detalle-media-list-box">
                            <p class="detalle-media-label">Añadir a lista</p>
                            <form method="POST" action="{{ route('guardar_en_lista') }}">
                                @csrf
                                <input type="hidden" name="pelicula_id" value="{{ $pelicula['id'] }}">
                                <div class="detalle-media-list-row">
                                    <select name="lista_id" aria-label="Elegir lista" class="detalle-media-select">
                                        <option value="">Selecciona...</option>
                                        @foreach($listas as $lista)
                                            <option value="{{ $lista->id }}">{{ $lista->nombre }}</option>
                                        @endforeach
                                    </select>
                                    <button class="detalle-media-btn-primary">
                                        Añadir
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    {{--ACTORES --}}
                    <div class="detalle-media-section">
                        <p class="detalle-media-label">Reparto</p>
                        <div class="detalle-media-grid">
                            @foreach($actores as $actor)
                                <div class="detalle-media-card">
                                    @if($actor['profile_path'])
                                        <img alt="{{ $actor['name'] }}" loading="lazy" src="https://image.tmdb.org/t/p/w200{{ $actor['profile_path'] }}">
                                    @else
                                        <img alt="{{ $actor['name'] }}" loading="lazy" src="{{ Storage::url('default.png') }}">
                                    @endif
                                    <p class="detalle-media-name">{{ $actor['name'] }}</p>
                                    <p class="detalle-media-sub">
                                        {{ $actor['character'] ?? '' }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('layouts.recomendadas', ['recomendadas' => $recomendadas ?? [], 'rutaDetalle' => 'ver_detalle_pelicula', 'campoTitulo' => 'title', 'encabezado' => 'Si te gustó esta película'])

        @include('layouts.resenas-detalle', [
            'guardarRoute' => 'guardar_resena', 'campo' => 'pelicula_id', 'itemId' => $pelicula['id'],
            'actualizarRoute' => 'actualizar_resena', 'eliminarRoute' => 'eliminar_resena', 'tipoTexto' => 'película',
        ])
    </div>
    @include('layouts.visor-detalle')
@endsection