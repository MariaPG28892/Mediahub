@extends('layouts.app')

@section('title', 'Contenido oculto')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    @php
        $volver = auth()->user()->role === 'admin' ? route('admin_index') : route('gestor_index');
        $tipos = ['pelicula' => ['Película', 'fas fa-film'], 'serie' => ['Serie', 'fas fa-video'], 'videojuego' => ['Videojuego', 'fas fa-gamepad']];
    @endphp
    <div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm">
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Contenido oculto</h2>
                <p class="adm-sub">{{ $ocultos->count() }} {{ $ocultos->count() === 1 ? 'título oculto' : 'títulos ocultos' }} del catálogo</p>
            </div>
            <a href="{{ $volver }}" class="gestor-atras">Volver al panel</a>
        </header>

        @if($ocultos->count())
            <div class="adm-ocultos">
                @foreach($ocultos as $item)
                    @php [$nombreTipo, $icono] = $tipos[$item->tipo] ?? [ucfirst($item->tipo), 'fas fa-circle']; @endphp
                    <article class="adm-oculto">
                        <img alt="" loading="lazy" src="{{ $item->imagen ?? Storage::url('default.png') }}" class="adm-oculto-img">
                        <div class="adm-oculto-texto">
                            <span class="adm-tipo"><i class="{{ $icono }}" aria-hidden="true"></i> {{ $nombreTipo }}</span>
                            <strong>{{ $item->titulo ?? 'Contenido no disponible' }}</strong>
                            <span class="adm-nota">ID API: {{ $item->api_id }}</span>
                        </div>
                        <form method="POST" action="{{ route('contenido_mostrar') }}">
                            @csrf
                            <input type="hidden" name="id" value="{{ $item->api_id }}">
                            <input type="hidden" name="tipo" value="{{ $item->tipo }}">
                            <button type="submit" class="gestor-btn gestor-btn-aprobar"><i class="fas fa-eye" aria-hidden="true"></i> Mostrar</button>
                        </form>
                    </article>
                @endforeach
            </div>
        @else
            <p class="adm-vacio"><i class="fas fa-check-circle" aria-hidden="true"></i> No hay contenido oculto.</p>
        @endif
    </div>
    </div>
@endsection
