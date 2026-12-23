@extends('layouts.app')

@section('title', 'Panel de gestor')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    <div class="perfil-container gestor-container">
        {{-- HEADER --}}
        <div class="cabecera-seccion">
            <h2 class="gestor-titulo">
                Panel de gestor
            </h2>
        </div>
        {{-- ESTADÍSTICAS --}}
        <div class="gestor-stats">
            <div class="gestor-stat">
                <span class="stat-num">{{ $usuariosActivos }}</span>
                <span class="stat-label">usuarios activos recientemente</span>
                <span class="stat-sub">Últimos 7 días</span>
            </div>
            <div class="gestor-stat">
                <span class="stat-num">{{ $totalUsuarios }}</span>
                <span class="stat-label">usuarios registrados</span>
                <span class="stat-sub">Total</span>
            </div>
            <div class="gestor-stat gestor-stat-aviso">
                <span class="stat-num">{{ $totalPendientes }}</span>
                <span class="stat-label">reseñas en total por moderar</span>
                <span class="stat-sub">
                    Películas: {{ $peliculasPendientes }} |
                    Series: {{ $seriesPendientes }} |
                    Juegos: {{ $videojuegosPendientes }}
                </span>
            </div>
        </div>
        {{--gestion --}}
        <div class="perfil-seccion">
            <div class="cabecera-seccion">
                <h3>Gestión</h3>
            </div>
            <div class="gestor-accesos">
                <a href="{{ route('gestor_peliculas') }}" class="gestor-acceso">
                    <i class="fas fa-film" aria-hidden="true"></i> Gestionar reseñas de películas
                </a>
                <a href="{{ route('gestor_series') }}" class="gestor-acceso">
                    <i class="fas fa-video" aria-hidden="true"></i> Gestionar reseñas de series
                </a>
                <a href="{{ route('gestor_videojuegos') }}" class="gestor-acceso">
                    <i class="fas fa-gamepad" aria-hidden="true"></i> Gestionar reseñas de videojuegos
                </a>
                <a href="{{ route('gestor_usuarios') }}" class="gestor-acceso">
                    <i class="fas fa-users" aria-hidden="true"></i> Gestionar usuarios
                </a>
                <a href="{{ route('contenido_oculto') }}" class="gestor-acceso">
                    <i class="fas fa-eye-slash" aria-hidden="true"></i> Gestionar contenido
                </a>
            </div>
        </div>
        {{-- RESEÑAS RECIENTES --}}
        <div class="perfil-seccion gestor-seccion">
            <div class="cabecera-seccion">
                <h3>Reseñas recientes</h3>
            </div>
            <div class="resenas">
                {{-- PELÍCULAS --}}
                @foreach($ultimasPeliculas as $resena)
                    <div class="resena-card gestor-card">
                        <div class="resena-info gestor-user">
                            <img alt="Foto de {{ $resena->usuario->name }}" loading="lazy" src="{{ $resena->usuario->foto ? Storage::url($resena->usuario->foto) : Storage::url('default.png') }}" class="gestor-avatar">
                            <div class="gestor-user-text">
                                <strong>{{ $resena->usuario->name }}</strong>
                                <strong class="gestor-subtext">
                                    <i class="fas fa-film"></i> {{ $resena->pelicula->titulo ?? 'Película' }}
                                </strong>
                            </div>
                        </div>
                        <div class="resena-texto">
                            {{ $resena->contenido }}
                        </div>
                    </div>
                @endforeach
                {{-- SERIES --}}
                @foreach($ultimasSeries as $resena)
                    <div class="resena-card gestor-card">
                        <div class="resena-info gestor-user">
                            <img alt="Foto de {{ $resena->usuario->name }}" loading="lazy" src="{{ $resena->usuario->foto ? Storage::url($resena->usuario->foto)  : Storage::url('default.png') }}" class="gestor-avatar">
                            <div class="gestor-user-text">
                                <strong>{{ $resena->usuario->name }}</strong>
                                <strong class="gestor-subtext">
                                    <i class="fas fa-video"></i> {{ $resena->serie->titulo ?? 'Serie' }}
                                </strong>
                            </div>
                        </div>
                        <div class="resena-texto">
                            {{ $resena->contenido }}
                        </div>
                    </div>
                @endforeach
                {{-- VIDEOJUEGOS --}}
                @foreach($ultimasVideojuegos as $resena)
                    <div class="resena-card gestor-card">
                        <div class="resena-info gestor-user">
                            <img alt="Foto de {{ $resena->usuario->name }}" loading="lazy" src="{{ $resena->usuario->foto ? Storage::url($resena->usuario->foto) : Storage::url('default.png') }}" class="gestor-avatar">
                            <div class="gestor-user-text">
                                <strong>{{ $resena->usuario->name }}</strong>
                                <strong class="gestor-subtext">
                                    <i class="fas fa-gamepad"></i> {{ $resena->videojuego->nombre ?? 'Videojuego' }}
                                </strong>
                            </div>
                        </div>
                        <div class="resena-texto">
                            {{ $resena->contenido }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection