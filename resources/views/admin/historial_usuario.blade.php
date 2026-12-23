@extends('layouts.app')

@section('title', 'Historial de ' . $usuario->nombre_usuario)

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    @php
        $esAdminPanel = auth()->user()->role === 'admin';
        $volver = $esAdminPanel ? route('admin_usuarios') : route('gestor_usuarios');
        $catalogoAcciones = \App\Models\RegistroAccion::ACCIONES;
        $roles = ['usuario' => 'Usuario', 'gestor' => 'Gestor', 'admin' => 'Admin'];
        $hasta = $usuario->bloqueado_hasta?->timezone('Europe/Madrid');
    @endphp
    <div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm">
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Historial de {{ $usuario->nombre_usuario }}</h2>
                <p class="adm-sub">{{ $usuario->name }} · {{ $usuario->email }}</p>
            </div>
            <a href="{{ $volver }}" class="gestor-atras">Volver a usuarios</a>
        </header>

        <section class="adm-panel adm-hist-estado" aria-label="Estado de la cuenta">
            <div class="adm-hist-chips">
                <span class="adm-chip">{{ $roles[$usuario->role] ?? ucfirst($usuario->role) }}</span>
                @if($usuario->bloqueado)
                    <span class="adm-chip adm-chip-rojo">Bloqueado{{ $hasta ? ' hasta ' . $hasta->format('d/m/Y H:i') : ' sin fecha de fin' }}</span>
                @else
                    <span class="adm-chip adm-chip-verde">Activo</span>
                @endif
            </div>
            <dl class="adm-comunidad">
                <div><dt>Miembro desde</dt><dd>{{ $usuario->created_at?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>Último acceso</dt><dd>{{ $usuario->ultimo_login?->format('d/m/Y H:i') ?? 'Nunca' }}</dd></div>
                @if($usuario->bloqueado && $usuario->motivo_bloqueo)
                    <div><dt>Motivo del bloqueo</dt><dd>{{ $usuario->motivo_bloqueo }}</dd></div>
                @endif
            </dl>
        </section>

        <section class="gestor-stats adm-kpis" aria-label="Resumen del usuario">
            <div class="gestor-stat"><span class="stat-num">{{ $totalResenas }}</span><span class="stat-label">reseñas escritas</span></div>
            <div class="gestor-stat"><span class="stat-num">{{ $porEstado['pendientes'] }}</span><span class="stat-label">pendientes de moderar</span></div>
            <div class="gestor-stat"><span class="stat-num">{{ $denunciasRecibidas }}</span><span class="stat-label">denuncias recibidas</span></div>
            <div class="gestor-stat"><span class="stat-num">{{ $bloqueos }}</span><span class="stat-label">bloqueos anteriores</span></div>
        </section>

        <div class="adm-hist-columnas">
            <section class="adm-panel" aria-labelledby="hist-acciones">
                <h3 id="hist-acciones" class="cabecera-seccion">Acciones del equipo sobre este usuario</h3>
                @forelse($acciones as $r)
                    @php [$texto, $icono] = $catalogoAcciones[$r->accion] ?? [$r->accion, 'fas fa-circle']; @endphp
                    <article class="adm-accion">
                        <span class="adm-registro-icono"><i class="{{ $icono }}" aria-hidden="true"></i></span>
                        <div class="adm-u-texto">
                            <strong>{{ $r->actor }} · {{ $texto }}</strong>
                            @if($r->detalle)<span class="adm-nota">{{ $r->detalle }}</span>@endif
                        </div>
                        <time class="adm-nota" datetime="{{ $r->created_at->toIso8601String() }}">{{ $r->created_at->format('d/m/Y H:i') }}</time>
                    </article>
                @empty
                    <p class="adm-vacio"><i class="fas fa-check-circle" aria-hidden="true"></i> Sin acciones registradas: historial limpio.</p>
                @endforelse
            </section>

            <section class="adm-panel" aria-labelledby="hist-resenas">
                <h3 id="hist-resenas" class="cabecera-seccion">Últimas reseñas</h3>
                @forelse($resenas as $r)
                    <article class="adm-accion">
                        <span class="adm-registro-icono"><i class="{{ $r->tipo_icono }}" aria-hidden="true"></i></span>
                        <div class="adm-u-texto">
                            <strong>{{ $r->titulo_media }}</strong>
                            <span class="adm-nota">{{ \Illuminate\Support\Str::limit($r->contenido, 110) }}</span>
                        </div>
                        <span class="adm-chip {{ $r->aprobada ? 'adm-chip-verde' : '' }}">{{ $r->aprobada ? 'Aprobada' : 'Pendiente' }}</span>
                    </article>
                @empty
                    <p class="adm-vacio">Este usuario aún no ha escrito reseñas.</p>
                @endforelse
                @if($totalResenas > $resenas->count())
                    <p class="adm-nota">Mostrando las {{ $resenas->count() }} más recientes de {{ $totalResenas }}.</p>
                @endif
                <p class="adm-nota">Ha enviado {{ $denunciasHechas }} {{ $denunciasHechas === 1 ? 'denuncia' : 'denuncias' }} a reseñas de otros.</p>
            </section>
        </div>
    </div>
    </div>
@endsection
