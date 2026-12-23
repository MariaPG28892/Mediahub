@extends('layouts.app')

@section('title', 'Panel Admin')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    <div class="perfil-container gestor-container">
        {{-- HEADER --}}
        <div class="cabecera-seccion">
            <h2 class="gestor-titulo">Panel de administrador</h2>
        </div>
        {{-- ESTADÍSTICAS DE USUARIOS Y RESEÑAS--}}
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
                <span class="stat-num">{{ $totalResenasPendientes }}</span>
                <span class="stat-label">reseñas en total pendientes</span>
                <span class="stat-sub">Por moderar</span>
            </div>
            <div class="gestor-stat gestor-stat-rojo">
                <span class="stat-num">{{ $bloqueados }}</span>
                <span class="stat-label">usuarios bloqueados</span>
                <span class="stat-sub">Sin acceso</span>
            </div>
        </div>

        {{-- SECCIÓN DE GESTIÓN DE ADMINISTRADOR --}}
        <div class="perfil-seccion">
            <div class="cabecera-seccion">
                <h3>Gestión</h3>
            </div>
            <div class="gestor-accesos">
                <a href="{{ route('admin_usuarios') }}" class="gestor-acceso">
                    <i class="fas fa-users" aria-hidden="true"></i> Gestión de usuarios
                </a>
                <a href="{{ route('admin_index_data_table') }}" class="gestor-acceso">
                    <i class="fas fa-table" aria-hidden="true"></i> Tabla de datos de usuarios
                </a>
                <a href="{{ route('admin_peliculas') }}" class="gestor-acceso">
                    <i class="fas fa-film" aria-hidden="true"></i> Reseñas de películas
                </a>
                <a href="{{ route('admin_series') }}" class="gestor-acceso">
                    <i class="fas fa-video" aria-hidden="true"></i> Reseñas de series
                </a>
                <a href="{{ route('admin_videojuegos') }}" class="gestor-acceso">
                    <i class="fas fa-gamepad" aria-hidden="true"></i> Reseñas de videojuegos
                </a>
                <a href="{{ route('contenido_oculto') }}" class="gestor-acceso">
                    <i class="fas fa-eye-slash" aria-hidden="true"></i> Contenido oculto
                </a>
            </div>
        </div>
    </div>
@endsection
