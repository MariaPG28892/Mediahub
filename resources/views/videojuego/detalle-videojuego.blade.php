@extends('layouts.app')

@section('title', 'Detalle Juego')
@section('tiene_h1', '1')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-secciones.css') }}">
@endsection

@section('content')
    <div class="detalle-media-container">
        @if(Auth::user()->role === 'gestor' || Auth::user()->role === 'admin')
            @if($oculta)
                {{-- MOSTRAR --}}
                <form method="POST" action="{{ route('videojuego_mostrar') }}">
                    @csrf
                    <input type="hidden" name="videojuego_id" value="{{ $juego['id'] }}">
                    <button class="gestor-boton">
                        Mostrar
                    </button>
                </form>
            @else
                {{-- OCULTAR --}}
                <form method="POST" action="{{ route('videojuego_ocultar') }}">
                    @csrf
                    <input type="hidden" name="videojuego_id" value="{{ $juego['id'] }}">

                    <button class="gestor-boton">
                        Ocultar
                    </button>
                </form>
            @endif
        @endif
        @include('layouts.cabecera-detalle', [
            'titulo' => $juego['name'] ?? 'Sin nombre',
            'fondo' => $juego['background_image_additional'] ?? $juego['background_image'] ?? null,
            'fecha' => $juego['released'] ?? null,
            'nota' => $juego['rating'] ?? 0,
            'notaMax' => 5,
            'generos' => collect($juego['genres'] ?? [])->pluck('name')->all(),
            'datos' => [],
        ])
        <div class="detalle-media-layout">
            {{--IZQUIERDA--}}
            <div class="detalle-media-izquierda">
                <div class="detalle-media-poster-juego">
                    <img alt="Imagen de {{ $juego['name'] ?? 'el videojuego' }}" src="{{ $juego['background_image'] ?? asset('images/no-poster.png') }}">
                </div>
                {{--ESTADO--}}
                <div class="detalle-media-actions">
                    <form method="POST" action="{{ route('guardar_estado_videojuego') }}">
                        @csrf
                        <input type="hidden" name="videojuego_id" value="{{ $juego['id'] }}">

                        <button class="detalle-media-btn {{ ($estado ?? null) == 'pendiente' ? 'active' : '' }}"
                            name="estado" value="pendiente">
                            <i class="fas fa-bookmark"></i> Pendiente
                        </button>

                        <button class="detalle-media-btn {{ ($estado ?? null) == 'jugado' ? 'active' : '' }}"
                            name="estado" value="jugado">
                            <i class="fas fa-check"></i> Jugado
                        </button>

                        <button class="detalle-media-btn {{ ($estado ?? null) == 'favorito' ? 'active' : '' }}"
                            name="estado" value="favorito">
                            <i class="fas fa-heart"></i> Favorito
                        </button>
                    </form>
                </div>
            </div>
            {{--DERECHA--}}
            <div class="detalle-media-right">
                <div class="detalle-media-box">
                    {{-- DESCRIPCIÓN --}}
                    <p class="detalle-media-label">Descripción</p>
                    <p class="detalle-media-text">
                        {!! nl2br(e($juego['description_raw'] ?? 'Sin descripción')) !!}
                    </p>

                    @include('layouts.ficha-datos', ['items' => $ficha])
                    @if(count($etiquetas))
                        <p class="detalle-media-label">Etiquetas</p>
                        <div class="contenedor-generos">
                            @foreach($etiquetas as $etiqueta)
                                <span class="genero-etiqueta">{{ $etiqueta }}</span>
                            @endforeach
                        </div>
                    @endif

                    {{-- PUNTUACION Y LISTA--}}
                    <div class="detalle-media-rating-grid">
                        {{-- PUNTUACION--}}
                        <div class="detalle-media-rating-box">
                            <p class="detalle-media-label">Tu puntuación</p>
                            <form method="POST" action="{{ route('guardar_rating_videojuego') }}">
                                @csrf
                                <input type="hidden" name="videojuego_id" value="{{ $juego['id'] }}">
                                <div class="detalle-media-estrellas">
                                    @for ($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="star{{ $i }}" name="puntuacion" value="{{ $i }}"
                                            {{ (int)($puntuacion ?? 0) === $i ? 'checked' : '' }}>
                                        <label for="star{{ $i }}"><i class="fas fa-star"></i></label>
                                    @endfor
                                </div>
                                <button class="detalle-media-btn-primary">
                                    Guardar puntuación
                                </button>
                            </form>
                        </div>
                        {{-- LISTA --}}
                        <div class="detalle-media-list-box">
                            <p class="detalle-media-label">Añadir a lista</p>
                            <form method="POST" action="{{ route('videojuego_guardar_lista') }}">
                                @csrf
                                <input type="hidden" name="videojuego_id" value="{{ $juego['id'] }}">
                                <div class="detalle-media-list-row">
                                    <select name="lista_id" aria-label="Elegir lista" class="detalle-media-select" required>
                                        <option value="">Selecciona...</option>
                                            @foreach($listas as $lista)
                                                <option value="{{ $lista->id }}">
                                                    {{ $lista->nombre }}
                                                </option>
                                            @endforeach
                                        </option>
                                    </select>
                                    <button class="detalle-media-btn-primary">
                                        Añadir
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    {{--PLATAFORMAS--}}
                    <div class="detalle-media-section">
                        <p class="detalle-media-label">Plataformas</p>
                        <div class="detalle-media-grid">
                            @foreach($plataformas as $platform)
                                <div class="detalle-media-card">
                                    <div class="platform-icon">
                                        @if(($platform['slug'] ?? '') === 'pc')
                                            <i class="fas fa-desktop fa-2x"></i>
                                        @elseif(str_contains($platform['slug'] ?? '', 'playstation'))
                                            <i class="fab fa-playstation fa-2x"></i>
                                        @elseif(str_contains($platform['slug'] ?? '', 'xbox'))
                                            <i class="fab fa-xbox fa-2x"></i>
                                        @elseif(str_contains($platform['slug'] ?? '', 'nintendo'))
                                            <i class="fas fa-gamepad fa-2x"></i>
                                        @elseif(str_contains($platform['slug'] ?? '', 'linux'))
                                            <i class="fab fa-linux fa-2x"></i>
                                        @elseif(str_contains($platform['slug'] ?? '', 'mac'))
                                            <i class="fab fa-apple fa-2x"></i>
                                        @else
                                            <i class="fas fa-gamepad fa-2x"></i>
                                        @endif
                                        <p class="detalle-media-name">
                                            {{ $platform['name'] ?? '' }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    {{-- CAPTURAS --}}
                    @if($capturas->isNotEmpty())
                        <div class="detalle-media-section">
                            <p class="detalle-media-label">Capturas</p>
                            <div class="capturas-grid">
                                @foreach($capturas as $captura)
                                    <button type="button" class="captura" data-imagen="{{ $captura }}" data-alt="Captura {{ $loop->iteration }} de {{ $juego['name'] ?? 'el videojuego' }}" aria-label="Ampliar captura {{ $loop->iteration }}">
                                        <img alt="" loading="lazy" src="{{ $captura }}">
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        {{--RESEÑAS--}}
        @include('layouts.resenas-detalle', [
            'guardarRoute' => 'guardar_resena_videojuego', 'campo' => 'videojuego_id', 'itemId' => $juego['id'],
            'actualizarRoute' => 'actualizar_resena_videojuego', 'eliminarRoute' => 'eliminar_resena_videojuego', 'tipoTexto' => 'juego',
        ])
    </div>
    @include('layouts.visor-detalle')
@endsection