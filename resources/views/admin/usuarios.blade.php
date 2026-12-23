@extends('layouts.app')

@section('title', 'Gestión de usuarios')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    @php
        $roles = ['usuario' => 'Usuario', 'gestor' => 'Gestor', 'admin' => 'Admin'];
        $filtros = [
            ['Todos', null, null, $totales['todos']],
            ['Usuarios', 'usuario', null, $totales['usuario']],
            ['Gestores', 'gestor', null, $totales['gestor']],
            ['Admins', 'admin', null, $totales['admin']],
            ['Bloqueados', null, 'bloqueado', $totales['bloqueados']],
        ];
    @endphp
    <div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm">
        {{-- CABECERA --}}
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Gestión de usuarios</h2>
                <p class="adm-sub">{{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'usuario encontrado' : 'usuarios encontrados' }}</p>
            </div>
            <div class="adm-cab-acciones">
                <a href="{{ route('admin_exportar_usuarios', array_filter(['buscar' => $buscar, 'rol' => $rol, 'estado' => $estado])) }}" class="adm-exportar"><i class="fas fa-file-excel" aria-hidden="true"></i> Exportar{{ ($buscar !== '' || $rol || $estado) ? ' esta selección' : '' }}</a>
                <a href="{{ route('admin_index') }}" class="gestor-atras">Volver al panel</a>
            </div>
        </header>

        {{-- BÚSQUEDA --}}
        <form method="GET" action="{{ route('admin_usuarios') }}" class="adm-buscador" role="search">
            <label for="buscar" class="visualmente-oculto">Buscar usuarios</label>
            <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" placeholder="Buscar por usuario, nombre o email…" autocomplete="off">
            @if($rol)<input type="hidden" name="rol" value="{{ $rol }}">@endif
            @if($estado)<input type="hidden" name="estado" value="{{ $estado }}">@endif
            <button type="submit" class="gestor-btn gestor-btn-azul"><i class="fas fa-search" aria-hidden="true"></i> Buscar</button>
            @if($buscar !== '')
                <a href="{{ route('admin_usuarios', array_filter(['rol' => $rol, 'estado' => $estado])) }}" class="adm-limpiar">Limpiar</a>
            @endif
        </form>

        {{-- FILTROS --}}
        <nav class="adm-filtros" aria-label="Filtrar usuarios">
            @foreach($filtros as [$nombre, $r, $e, $total])
                @php $activo = $rol === $r && $estado === $e; @endphp
                <a href="{{ route('admin_usuarios', array_filter(['buscar' => $buscar, 'rol' => $r, 'estado' => $e])) }}"
                   class="adm-filtro {{ $activo ? 'activo' : '' }}" @if($activo) aria-current="true" @endif>
                    {{ $nombre }} <span>{{ $total }}</span>
                </a>
            @endforeach
        </nav>

        {{-- LISTA --}}
        <div class="adm-usuarios-lista">
            @forelse($usuarios as $user)
                @php $esAdmin = $user->role === 'admin'; @endphp
                <article class="adm-u {{ $user->bloqueado ? 'adm-u-bloqueado' : '' }}">
                    <div class="adm-u-info">
                        <img alt="" loading="lazy" src="{{ $user->foto ? Storage::url($user->foto) : Storage::url('default.png') }}" class="gestor-avatar">
                        <div class="adm-u-texto">
                            <strong>{{ $user->nombre_usuario }}</strong>
                            <span class="adm-nota">{{ $user->name }} · {{ $user->email }}</span>
                            <span class="adm-nota">Registro {{ $user->created_at->format('d/m/Y') }} · {{ $user->ultimo_login ? 'último acceso '.$user->ultimo_login->format('d/m/Y H:i') : 'sin accesos' }}</span>
                        </div>
                    </div>

                    <div class="adm-u-estado">
                        <span class="adm-chip {{ $esAdmin ? 'adm-chip-magenta' : '' }}">{{ $roles[$user->role] ?? ucfirst($user->role) }}</span>
                        @if($user->bloqueado)
                            <span class="adm-chip adm-chip-rojo">Bloqueado{{ $user->bloqueado_hasta ? ' hasta ' . $user->bloqueado_hasta->timezone('Europe/Madrid')->format('d/m H:i') : '' }}</span>
                        @else
                            <span class="adm-chip adm-chip-verde">Activo</span>
                        @endif
                    </div>

                    <div class="adm-u-acciones">
                        <a href="{{ route('usuario_historial', $user->id) }}" class="gestor-btn gestor-btn-azul"><i class="fas fa-history" aria-hidden="true"></i> Historial</a>
                        @if($esAdmin)
                            <span class="adm-nota"><i class="fas fa-shield-alt" aria-hidden="true"></i> Cuenta protegida</span>
                        @else
                            <form method="POST" action="{{ route('admin_cambiar_rol', $user->id) }}" class="adm-u-rol">
                                @csrf
                                <select name="role" aria-label="Rol de {{ $user->nombre_usuario }}">
                                    @foreach($roles as $valor => $texto)
                                        <option value="{{ $valor }}" @selected($user->role === $valor)>{{ $texto }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="gestor-btn gestor-btn-azul">Cambiar rol</button>
                            </form>

                            @if(!$user->bloqueado)
                                @include('layouts.form-bloqueo', ['user' => $user, 'accion' => route('admin_bloquear', $user->id)])
                            @else
                                <form method="POST" action="{{ route('admin_desbloquear', $user->id) }}">
                                    @csrf
                                    <button type="submit" class="gestor-btn gestor-btn-aprobar"><i class="fas fa-unlock" aria-hidden="true"></i> Desbloquear</button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('admin_eliminar', $user->id) }}" onsubmit="return confirm('¿Eliminar a {{ e($user->nombre_usuario) }} y todos sus datos? Esta acción no se puede deshacer.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="gestor-btn adm-btn-peligro"><i class="fas fa-trash" aria-hidden="true"></i> Eliminar</button>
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
