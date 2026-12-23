@extends('layouts.app')

@section('title', 'Panel Admin')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    <div class="perfil-container gestor-container adm">
        {{-- CABECERA --}}
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Panel de administrador</h2>
                <p class="adm-sub">Resumen de MediaHub · {{ now()->locale('es')->translatedFormat('l j \d\e F') }}</p>
            </div>
            @if($resumen['pendientes'] > 0)
                <a href="{{ route('admin_peliculas') }}" class="adm-alerta">
                    <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                    {{ $resumen['pendientes'] }} {{ $resumen['pendientes'] === 1 ? 'reseña pendiente' : 'reseñas pendientes' }}
                </a>
            @endif
        </header>

        {{-- GESTIÓN --}}
        <nav class="adm-gestion" aria-label="Gestión del panel">
            <a href="{{ route('admin_usuarios') }}" class="adm-gestion-item">
                <i class="fas fa-users" aria-hidden="true"></i>
                <span class="adm-gestion-texto"><strong>Usuarios</strong><span>Roles, bloqueos y cuentas</span></span>
                <span class="adm-gestion-n">{{ $resumen['usuarios'] }} registrados</span>
            </a>
            <a href="{{ route('admin_index_data_table') }}" class="adm-gestion-item">
                <i class="fas fa-table" aria-hidden="true"></i>
                <span class="adm-gestion-texto"><strong>Tabla de datos</strong><span>Busca y ordena todos los usuarios</span></span>
            </a>
            <a href="{{ route('admin_peliculas') }}" class="adm-gestion-item">
                <i class="fas fa-film" aria-hidden="true"></i>
                <span class="adm-gestion-texto"><strong>Reseñas de películas</strong><span>Aprobar y moderar</span></span>
                <span class="adm-gestion-n">{{ $resumen['pendientesPorTipo']['peliculas'] }} pendientes</span>
            </a>
            <a href="{{ route('admin_series') }}" class="adm-gestion-item">
                <i class="fas fa-video" aria-hidden="true"></i>
                <span class="adm-gestion-texto"><strong>Reseñas de series</strong><span>Aprobar y moderar</span></span>
                <span class="adm-gestion-n">{{ $resumen['pendientesPorTipo']['series'] }} pendientes</span>
            </a>
            <a href="{{ route('admin_videojuegos') }}" class="adm-gestion-item">
                <i class="fas fa-gamepad" aria-hidden="true"></i>
                <span class="adm-gestion-texto"><strong>Reseñas de videojuegos</strong><span>Aprobar y moderar</span></span>
                <span class="adm-gestion-n">{{ $resumen['pendientesPorTipo']['videojuegos'] }} pendientes</span>
            </a>
            <a href="{{ route('contenido_oculto') }}" class="adm-gestion-item">
                <i class="fas fa-eye-slash" aria-hidden="true"></i>
                <span class="adm-gestion-texto"><strong>Contenido oculto</strong><span>Títulos retirados del catálogo</span></span>
            </a>
            <a href="{{ route('denuncias_index') }}" class="adm-gestion-item">
                <i class="fas fa-flag" aria-hidden="true"></i>
                <span class="adm-gestion-texto"><strong>Denuncias</strong><span>Reseñas denunciadas por usuarios</span></span>
                <span class="adm-gestion-n">{{ $resumen['denuncias'] }} pendientes</span>
            </a>
            <a href="{{ route('admin_registro') }}" class="adm-gestion-item">
                <i class="fas fa-history" aria-hidden="true"></i>
                <span class="adm-gestion-texto"><strong>Registro de acciones</strong><span>Quién hizo qué en el panel</span></span>
            </a>
        </nav>

        {{-- CONTADORES --}}
        <div class="gestor-stats adm-kpis">
            <div class="gestor-stat">
                <span class="stat-num">{{ $resumen['activos'] }}</span>
                <span class="stat-label">usuarios activos recientemente</span>
                <span class="stat-sub">Últimos 7 días</span>
            </div>
            <div class="gestor-stat">
                <span class="stat-num">{{ $resumen['usuarios'] }}</span>
                <span class="stat-label">usuarios registrados</span>
                <span class="stat-sub">{{ $resumen['nuevos'] }} nuevos esta semana</span>
            </div>
            <div class="gestor-stat gestor-stat-aviso">
                <span class="stat-num">{{ $resumen['pendientes'] }}</span>
                <span class="stat-label">reseñas en total pendientes</span>
                <span class="stat-sub">Películas {{ $resumen['pendientesPorTipo']['peliculas'] }} · Series {{ $resumen['pendientesPorTipo']['series'] }} · Juegos {{ $resumen['pendientesPorTipo']['videojuegos'] }}</span>
            </div>
            <div class="gestor-stat gestor-stat-rojo">
                <span class="stat-num">{{ $resumen['bloqueados'] }}</span>
                <span class="stat-label">usuarios bloqueados</span>
                <span class="stat-sub">Sin acceso</span>
            </div>
            <div class="gestor-stat gestor-stat-violeta">
                <span class="stat-num">{{ $resumen['resenas'] }}</span>
                <span class="stat-label">reseñas publicadas</span>
                <span class="stat-sub">De los tres catálogos</span>
            </div>
            <div class="gestor-stat gestor-stat-violeta">
                <span class="stat-num">{{ $resumen['guardados'] }}</span>
                <span class="stat-label">títulos en listas</span>
                <span class="stat-sub">Pendientes, vistos y favoritos</span>
            </div>
        </div>

        {{-- GRÁFICOS --}}
        <div class="adm-fila">
            @foreach([['Nuevos usuarios por semana', $registros, 'titulo-registros', 'adm-barra-cian'], ['Reseñas por semana', $resenasSemana, 'titulo-resenas', 'adm-barra-magenta']] as [$titulo, $datos, $id, $clase])
                <section class="perfil-seccion adm-panel" aria-labelledby="{{ $id }}">
                    <div class="cabecera-seccion"><h3 id="{{ $id }}">{{ $titulo }}</h3><span class="adm-nota">Últimas 8 semanas</span></div>
                    <ol class="adm-barras {{ $clase }}">
                        @foreach($datos as $d)
                            <li>
                                <span class="adm-barra-valor">{{ $d['valor'] }}</span>
                                <span class="adm-barra" style="height: {{ max($d['alto'], $d['valor'] > 0 ? 4 : 1) }}%"></span>
                                <span class="adm-barra-etiqueta"><span class="visualmente-oculto">Semana del </span>{{ $d['etiqueta'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endforeach
        </div>

        {{-- POR MODERAR + MÁS GUARDADOS --}}
        <div class="adm-fila adm-fila-desigual">
            <section class="perfil-seccion adm-panel" aria-labelledby="titulo-moderar">
                <div class="cabecera-seccion">
                    <h3 id="titulo-moderar">Por moderar</h3>
                    <a href="{{ route('admin_peliculas') }}" class="coleccion-ver">Ver todas ›</a>
                </div>
                @forelse($pendientes as $r)
                    <article class="adm-pendiente">
                        <div class="adm-pendiente-cab">
                            <span class="adm-tipo"><i class="{{ $r['icono'] }}" aria-hidden="true"></i> {{ $r['tipoNombre'] }}</span>
                            <strong>{{ $r['titulo'] }}</strong>
                            <span class="adm-nota">{{ $r['usuario'] }} · {{ $r['cuando']->locale('es')->diffForHumans() }}</span>
                        </div>
                        <p class="adm-pendiente-texto">{{ \Illuminate\Support\Str::limit($r['texto'], 180) }}</p>
                        <div class="adm-pendiente-acciones">
                            <form action="{{ route('aprobar_resenas', [$r['tipo'], $r['id']]) }}" method="POST">
                                @csrf
                                <button type="submit" class="gestor-btn gestor-btn-aprobar">Aprobar</button>
                            </form>
                            <form action="{{ route('eliminar_resenas_gestor', [$r['tipo'], $r['id']]) }}" method="POST" onsubmit="return confirm('¿Rechazar y eliminar esta reseña?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="gestor-btn gestor-btn-rechazar">Rechazar</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="adm-vacio"><i class="fas fa-check-circle" aria-hidden="true"></i> No hay reseñas pendientes. Todo al día.</p>
                @endforelse
            </section>

            <section class="perfil-seccion adm-panel" aria-labelledby="titulo-guardados">
                <div class="cabecera-seccion"><h3 id="titulo-guardados">Más guardados</h3></div>
                @forelse($masGuardados as $i => $t)
                    <a href="{{ $t['url'] }}" class="adm-top">
                        <span class="adm-top-pos">{{ $i + 1 }}</span>
                        <span class="adm-top-texto">
                            <strong>{{ $t['titulo'] }}</strong>
                            <span class="adm-nota"><i class="{{ $t['icono'] }}" aria-hidden="true"></i> {{ $t['tipo'] }}</span>
                        </span>
                        <span class="adm-top-n">{{ $t['n'] }} <span class="visualmente-oculto">usuarios lo tienen</span></span>
                    </a>
                @empty
                    <p class="adm-vacio">Aún no hay títulos guardados.</p>
                @endforelse
            </section>
        </div>

        {{-- USUARIOS RECIENTES --}}
        <div class="adm-fila">
            <section class="perfil-seccion adm-panel" aria-labelledby="titulo-recientes">
                <div class="cabecera-seccion">
                    <h3 id="titulo-recientes">Usuarios recientes</h3>
                    <a href="{{ route('admin_usuarios') }}" class="coleccion-ver">Gestionar ›</a>
                </div>
                <div class="adm-usuarios">
                @foreach($usuariosRecientes as $u)
                    <div class="adm-usuario">
                        <img alt="" loading="lazy" src="{{ $u->foto ? Storage::url($u->foto) : Storage::url('default.png') }}" class="gestor-avatar">
                        <span class="adm-usuario-texto">
                            <strong>{{ $u->nombre_usuario }}</strong>
                            <span class="adm-nota">{{ $u->created_at->locale('es')->diffForHumans() }}</span>
                        </span>
                        @if($u->bloqueado)<span class="adm-chip adm-chip-rojo">Bloqueado</span>@endif
                        <span class="adm-chip">{{ ucfirst($u->role) }}</span>
                    </div>
                @endforeach
                </div>
            </section>

        </div>
    </div>
@endsection
