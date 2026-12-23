@extends('layouts.app')

@section('title', 'Panel de gestor')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    @php
        $recientes = collect()
            ->merge($ultimasPeliculas->map(fn ($r) => ['icono' => 'fas fa-film', 'tipo' => 'Película', 'titulo' => $r->pelicula->titulo ?? 'Película', 'r' => $r]))
            ->merge($ultimasSeries->map(fn ($r) => ['icono' => 'fas fa-video', 'tipo' => 'Serie', 'titulo' => $r->serie->titulo ?? 'Serie', 'r' => $r]))
            ->merge($ultimasVideojuegos->map(fn ($r) => ['icono' => 'fas fa-gamepad', 'tipo' => 'Videojuego', 'titulo' => $r->videojuego->nombre ?? 'Videojuego', 'r' => $r]))
            ->sortByDesc(fn ($x) => $x['r']->created_at);
    @endphp
    <div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm">
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Panel de gestor</h2>
                <p class="adm-sub">Moderación de MediaHub · {{ now()->locale('es')->translatedFormat('l j \d\e F') }}</p>
            </div>
            @if($totalPendientes > 0)
                <a href="{{ route('gestor_peliculas') }}" class="adm-alerta">
                    <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                    {{ $totalPendientes }} {{ $totalPendientes === 1 ? 'reseña pendiente' : 'reseñas pendientes' }}
                </a>
            @endif
        </header>

        {{-- CONTADORES --}}
        <div class="gestor-stats adm-kpis">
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
                <span class="stat-sub">Películas {{ $peliculasPendientes }} · Series {{ $seriesPendientes }} · Juegos {{ $videojuegosPendientes }}</span>
            </div>
        </div>

        {{-- RESEÑAS RECIENTES --}}
        <section class="perfil-seccion adm-panel" aria-labelledby="titulo-recientes">
            <div class="cabecera-seccion"><h3 id="titulo-recientes">Reseñas pendientes recientes</h3></div>
            @forelse($recientes as $x)
                @php $r = $x['r']; @endphp
                <article class="adm-pendiente">
                    <div class="adm-pendiente-cab">
                        <span class="adm-tipo"><i class="{{ $x['icono'] }}" aria-hidden="true"></i> {{ $x['tipo'] }}</span>
                        <strong>{{ $x['titulo'] }}</strong>
                        <span class="adm-nota">{{ $r->usuario->nombre_usuario ?? $r->usuario->name }} · {{ $r->created_at->locale('es')->diffForHumans() }}</span>
                    </div>
                    <p class="adm-pendiente-texto">{{ \Illuminate\Support\Str::limit($r->contenido, 180) }}</p>
                </article>
            @empty
                <p class="adm-vacio"><i class="fas fa-check-circle" aria-hidden="true"></i> No hay reseñas pendientes. Todo al día.</p>
            @endforelse
        </section>
    </div>
    </div>
@endsection
