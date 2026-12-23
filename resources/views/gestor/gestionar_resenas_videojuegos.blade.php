@extends('layouts.app')

@section('title', 'Gestión de videojuegos')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    <div class="perfil-container gestor-container">
        {{-- HEADER --}}
        <div class="cabecera-seccion gestor-header">
            <h2 class="gestor-titulo">
                Moderar reseñas de videojuegos
            </h2>
            {{--Según el rol te lleva a uno o a otro--}}
            @php
                $user = auth()->user();
                $ruta = $user->role === 'admin' ? route('admin_index') : route('gestor_index');
            @endphp

            <a href="{{ $ruta }}" class="gestor-atras">
                Volver al panel
            </a>
        </div>
        {{-- LISTA --}}
        <div class="resenas gestor-lista">
            @forelse($resenas as $resena)
                <div class="resena-card gestor-card">
                    <div class="resena-header">
                        <div class="resena-info gestor-user">
                            <img alt="Foto de {{ $resena->usuario->name }}" loading="lazy" src="{{ $resena->usuario->foto ? Storage::url($resena->usuario->foto) : Storage::url('default.png')}}" class="gestor-avatar">
                            <div class="gestor-user-text">
                                <strong>{{ $resena->usuario->name }}</strong>
                                <strong class="gestor-subtext">
                                    <i class="fas fa-gamepad"></i> {{ $resena->videojuego->nombre ?? 'Videojuego' }}
                                </strong>
                                <small class="gestor-subtext">
                                    Reseña:
                                </small>
                            </div>
                        </div>
                    </div>
                    {{-- FECHA Y AVISOS --}}
                    <div class="gestor-meta">
                        <time datetime="{{ $resena->created_at->toDateString() }}" title="{{ $resena->created_at->format('d/m/Y H:i') }}">{{ $resena->created_at->locale('es')->diffForHumans() }}</time>
                        @if($resena->spoiler)
                            <span class="gestor-etiqueta"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> Marcada como spoiler</span>
                        @endif
                    </div>
                    {{-- CONTENIDO RESEÑA --}}
                    <div class="resena-texto">
                        {{ $resena->contenido }}
                    </div>
                    {{-- ESTADOS --}}
                    <div class="gestor-acciones">
                        <form method="POST" action="{{ route('aprobar_resenas', ['videojuegos', $resena->id]) }}">
                            @csrf
                            <button class="gestor-btn gestor-btn-aprobar">
                                Aprobar
                            </button>
                        </form>
                        <form method="POST" action="{{ route('eliminar_resenas_gestor', ['videojuegos', $resena->id]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="gestor-btn gestor-btn-rechazar">
                                Eliminar
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="lista-vacia">No hay reseñas pendientes.</p>
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $resenas->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endsection