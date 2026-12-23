@extends('layouts.app')

@section('title', 'Comunidad')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    <div class="perfil-container comunidad">
        <header class="comunidad-cabecera">
            <h1>Comunidad</h1>
            <p>Encuentra a otros usuarios, mira sus listas y síguelos.</p>
        </header>

        <nav class="comunidad-tabs" aria-label="Secciones de comunidad">
            <a href="{{ route('usuarios_buscar') }}" @class(['activa' => $vista === 'buscar']) @if($vista === 'buscar') aria-current="page" @endif>Buscar</a>
            <a href="{{ route('usuarios_buscar', ['vista' => 'siguiendo']) }}" @class(['activa' => $vista === 'siguiendo']) @if($vista === 'siguiendo') aria-current="page" @endif>Siguiendo <span>{{ $totalSiguiendo }}</span></a>
            <a href="{{ route('usuarios_buscar', ['vista' => 'seguidores']) }}" @class(['activa' => $vista === 'seguidores']) @if($vista === 'seguidores') aria-current="page" @endif>Seguidores <span>{{ $totalSeguidores }}</span></a>
        </nav>

        @if($vista === 'buscar')
            <form method="GET" action="{{ route('usuarios_buscar') }}" class="comunidad-buscador" role="search">
                <label for="buscar-usuario" class="sr-only">Buscar usuario por nombre</label>
                <input id="buscar-usuario" type="search" name="q" value="{{ $buscar }}" maxlength="60" placeholder="Buscar por nombre de usuario…" autocomplete="off">
                <button type="submit"><i class="fas fa-search" aria-hidden="true"></i> Buscar</button>
            </form>
        @endif

        <p class="comunidad-resumen" role="status">
            @if($vista === 'buscar' && $buscar === '')
                Usuarios más recientes
            @elseif($vista === 'buscar')
                {{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'resultado' : 'resultados' }} para «{{ $buscar }}»
            @else
                {{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'usuario' : 'usuarios' }}
            @endif
        </p>

        @if($usuarios->isEmpty())
            <p class="comunidad-vacio">
                @if($vista === 'siguiendo') Todavía no sigues a nadie. Busca usuarios y pulsa «Seguir».
                @elseif($vista === 'seguidores') Todavía no tienes seguidores.
                @else No se ha encontrado ningún usuario.
                @endif
            </p>
        @else
            <ul class="comunidad-lista">
                @foreach($usuarios as $u)
                    @php
                        $resenas = $u->resenas_count + $u->resenas_series_count + $u->resenas_videojuegos_count;
                        $lo_sigo = in_array($u->id, $siguiendoIds, true);
                    @endphp
                    <li class="comunidad-usuario">
                        <a href="{{ route('perfil_publico', $u->id) }}" class="comunidad-enlace">
                            <img alt="" loading="lazy" src="{{ $u->foto ? Storage::url($u->foto) : Storage::url('default.png') }}">
                            <span class="comunidad-datos">
                                <strong>{{ $u->nombre_usuario }}@if(! $u->perfil_publico) <em class="comunidad-privado">Privado</em>@endif</strong>
                                @if($u->perfil_publico && $u->frase)<span class="comunidad-frase">“{{ \Illuminate\Support\Str::limit($u->frase, 70) }}”</span>@endif
                                <span class="comunidad-cifras">{{ $u->seguidores_count }} {{ $u->seguidores_count === 1 ? 'seguidor' : 'seguidores' }} · {{ $resenas }} {{ $resenas === 1 ? 'reseña' : 'reseñas' }}</span>
                            </span>
                        </a>
                        @if($lo_sigo)
                            <form method="POST" action="{{ route('dejar_seguir_usuario', $u->id) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-seguir btn-seguir-activo" aria-label="Dejar de seguir a {{ $u->nombre_usuario }}"><i class="fas fa-user-check" aria-hidden="true"></i> Siguiendo</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('seguir_usuario', $u->id) }}">
                                @csrf
                                <button type="submit" class="btn-seguir" aria-label="Seguir a {{ $u->nombre_usuario }}"><i class="fas fa-user-plus" aria-hidden="true"></i> Seguir</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if($usuarios->hasPages())
                <div class="comunidad-paginacion">{{ $usuarios->links() }}</div>
            @endif
        @endif
    </div>
@endsection
