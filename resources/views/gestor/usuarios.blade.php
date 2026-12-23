@extends('layouts.app')

@section('title', 'Gestión de usuarios')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    @php
        $roles = ['usuario' => 'Usuario', 'gestor' => 'Gestor'];
        $filtros = [['Todos', null], ['Activos', 'activo'], ['Bloqueados', 'bloqueado']];
    @endphp
    <div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm">
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Gestión de usuarios</h2>
                <p class="adm-sub">{{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'usuario encontrado' : 'usuarios encontrados' }}</p>
            </div>
            <a href="{{ route('gestor_index') }}" class="gestor-atras">Volver al panel</a>
        </header>

        <form method="GET" action="{{ route('gestor_usuarios') }}" class="adm-buscador" role="search">
            <label for="buscar" class="visualmente-oculto">Buscar usuarios</label>
            <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" placeholder="Buscar por usuario, nombre o email…" autocomplete="off">
            @if($estado)<input type="hidden" name="estado" value="{{ $estado }}">@endif
            <button type="submit" class="gestor-btn gestor-btn-azul"><i class="fas fa-search" aria-hidden="true"></i> Buscar</button>
            @if($buscar !== '')
                <a href="{{ route('gestor_usuarios', array_filter(['estado' => $estado])) }}" class="adm-limpiar">Limpiar</a>
            @endif
        </form>

        <nav class="adm-filtros" aria-label="Filtrar usuarios">
            @foreach($filtros as [$nombre, $e])
                <a href="{{ route('gestor_usuarios', array_filter(['buscar' => $buscar, 'estado' => $e])) }}" class="adm-filtro {{ $estado === $e ? 'activo' : '' }}" @if($estado === $e) aria-current="true" @endif>{{ $nombre }}</a>
            @endforeach
        </nav>

        <div class="adm-usuarios-lista">
            @forelse($usuarios as $user)
                <article class="adm-u adm-u-gestor {{ $user->bloqueado ? 'adm-u-bloqueado' : '' }}">
                    <div class="adm-u-info">
                        <img alt="" loading="lazy" src="{{ $user->foto ? Storage::url($user->foto) : Storage::url('default.png') }}" class="gestor-avatar">
                        <div class="adm-u-texto">
                            <strong>{{ $user->nombre_usuario }}</strong>
                            <span class="adm-nota">{{ $user->name }} · {{ $user->email }}</span>
                        </div>
                    </div>
                    <div class="adm-u-estado">
                        <span class="adm-chip">{{ $roles[$user->role] ?? ucfirst($user->role) }}</span>
                        @if($user->bloqueado)
                            <span class="adm-chip adm-chip-rojo">Bloqueado{{ $user->bloqueado_hasta ? ' hasta ' . $user->bloqueado_hasta->timezone('Europe/Madrid')->format('d/m H:i') : '' }}</span>
                        @else
                            <span class="adm-chip adm-chip-verde">Activo</span>
                        @endif
                    </div>
                    <div class="adm-u-acciones">
                        <a href="{{ route('usuario_historial', $user->id) }}" class="gestor-btn gestor-btn-azul"><i class="fas fa-history" aria-hidden="true"></i> Historial</a>
                        @if(!$user->bloqueado)
                            @include('layouts.form-bloqueo', ['user' => $user, 'accion' => route('gestor_bloquear_usuario', $user->id)])
                        @else
                            <form method="POST" action="{{ route('gestor_desbloquear_usuario', $user->id) }}">
                                @csrf
                                <button type="submit" class="gestor-btn gestor-btn-aprobar"><i class="fas fa-unlock" aria-hidden="true"></i> Desbloquear</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="adm-vacio">No hay usuarios que coincidan con la búsqueda.</p>
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $usuarios->links('pagination::bootstrap-4') }}
        </div>
    </div>
    </div>
@endsection
