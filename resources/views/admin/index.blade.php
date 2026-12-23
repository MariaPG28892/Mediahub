@extends('layouts.app')

@section('title', 'Panel Admin')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    <div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm">
        {{-- CABECERA --}}
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Panel de administrador</h2>
                <p class="adm-sub">Resumen de MediaHub · {{ now()->locale('es')->translatedFormat('l j \d\e F') }}</p>
            </div>
        </header>

        {{-- REQUIERE ATENCIÓN --}}
        <section class="adm-atencion" aria-labelledby="titulo-atencion">
            <h3 id="titulo-atencion" class="adm-atencion-titulo">Requiere atención</h3>
            <div class="adm-atencion-fila">
                @foreach([
                    ['n' => $atencion['pendientes'], 'texto' => 'reseñas por moderar', 'icono' => 'fas fa-comment-dots', 'ruta' => 'admin_peliculas'],
                    ['n' => $atencion['denuncias'], 'texto' => 'denuncias sin resolver', 'icono' => 'fas fa-flag', 'ruta' => 'denuncias_index'],
                    ['n' => $atencion['bloqueados'], 'texto' => 'usuarios bloqueados', 'icono' => 'fas fa-ban', 'ruta' => 'admin_usuarios'],
                    ['n' => $atencion['ocultos'], 'texto' => 'títulos ocultos', 'icono' => 'fas fa-eye-slash', 'ruta' => 'contenido_oculto'],
                ] as $q)
                    <a href="{{ route($q['ruta']) }}" @class(['adm-atencion-item', 'pendiente' => $q['n'] > 0])>
                        <i class="{{ $q['icono'] }}" aria-hidden="true"></i>
                        <span class="adm-atencion-n">{{ $q['n'] }}</span>
                        <span class="adm-atencion-texto">{{ $q['texto'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>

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
                <span class="stat-sub">{{ $resumen['nuevos'] }} nuevos esta semana @include('admin._tendencia', ['actual' => $resumen['nuevos'], 'anterior' => $resumen['nuevosAnterior']])</span>
            </div>
            <div class="gestor-stat gestor-stat-violeta">
                <span class="stat-num">{{ $resumen['resenas'] }}</span>
                <span class="stat-label">reseñas publicadas</span>
                <span class="stat-sub">{{ $resumen['resenasSemana'] }} esta semana @include('admin._tendencia', ['actual' => $resumen['resenasSemana'], 'anterior' => $resumen['resenasSemanaAnterior']])</span>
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

        {{-- REPARTO: roles y catálogos --}}
        <div class="adm-fila">
            <section class="perfil-seccion adm-panel" aria-labelledby="titulo-roles">
                <div class="cabecera-seccion"><h3 id="titulo-roles">Usuarios por rol</h3></div>
                <ul class="adm-hbarras adm-hbarras-cian">
                    @foreach($porRol as $f)
                        <li>
                            <span class="adm-hbarra-nombre">{{ $f['nombre'] }}</span>
                            <span class="adm-hbarra-pista" aria-hidden="true"><span style="width: {{ max($f['pct'], $f['n'] > 0 ? 3 : 0) }}%"></span></span>
                            <span class="adm-hbarra-valor">{{ $f['n'] }} <small>({{ $f['pct'] }}%)</small></span>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section class="perfil-seccion adm-panel" aria-labelledby="titulo-catalogos">
                <div class="cabecera-seccion"><h3 id="titulo-catalogos">Reseñas por catálogo</h3></div>
                <ul class="adm-hbarras adm-hbarras-magenta">
                    @foreach($porCatalogo as $f)
                        <li>
                            <span class="adm-hbarra-nombre">{{ $f['nombre'] }}</span>
                            <span class="adm-hbarra-pista" aria-hidden="true"><span style="width: {{ max($f['pct'], $f['n'] > 0 ? 3 : 0) }}%"></span></span>
                            <span class="adm-hbarra-valor">{{ $f['n'] }} <small>({{ $f['pendientes'] }} pend.)</small></span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        {{-- MÁS RESEÑADOS + COMUNIDAD --}}
        <div class="adm-fila">
            <section class="perfil-seccion adm-panel" aria-labelledby="titulo-resenados">
                <div class="cabecera-seccion"><h3 id="titulo-resenados">Más reseñados</h3></div>
                @forelse($masResenados as $i => $t)
                    <a href="{{ $t['url'] }}" class="adm-top">
                        <span class="adm-top-pos">{{ $i + 1 }}</span>
                        <span class="adm-top-texto">
                            <strong>{{ $t['titulo'] }}</strong>
                            <span class="adm-nota"><i class="{{ $t['icono'] }}" aria-hidden="true"></i> {{ $t['tipo'] }}</span>
                        </span>
                        <span class="adm-top-n">{{ $t['n'] }} <span class="visualmente-oculto">{{ $t['n'] === 1 ? 'reseña' : 'reseñas' }}</span></span>
                    </a>
                @empty
                    <p class="adm-vacio">Aún no hay reseñas publicadas.</p>
                @endforelse
            </section>
            <section class="perfil-seccion adm-panel" aria-labelledby="titulo-comunidad">
                <div class="cabecera-seccion"><h3 id="titulo-comunidad">Comunidad</h3><span class="adm-nota">Seguimientos y listas</span></div>
                <dl class="adm-comunidad">
                    <div><dt>Seguimientos entre usuarios</dt><dd>{{ $comunidad['seguimientos'] }}</dd></div>
                    <div><dt>Perfiles públicos</dt><dd>{{ $comunidad['perfilesPublicos'] }} <small>de {{ $resumen['usuarios'] }}</small></dd></div>
                    <div><dt>Listas públicas</dt><dd>{{ $comunidad['listasPublicas'] }} <small>de {{ $comunidad['listas'] }}</small></dd></div>
                </dl>
            </section>
        </div>

        {{-- ÚLTIMAS ACCIONES DEL EQUIPO --}}
        <section class="perfil-seccion adm-panel adm-acciones" aria-labelledby="titulo-acciones" style="margin-bottom: 20px;">
            <div class="cabecera-seccion">
                <h3 id="titulo-acciones">Últimas acciones del equipo</h3>
                <a href="{{ route('admin_registro') }}" class="coleccion-ver">Registro completo ›</a>
            </div>
            @forelse($ultimasAcciones as $r)
                <div class="adm-accion">
                    <span class="adm-accion-icono" aria-hidden="true"><i class="{{ \App\Models\RegistroAccion::ACCIONES[$r->accion][1] ?? 'fas fa-circle' }}"></i></span>
                    <span class="adm-accion-texto"><strong>{{ $r->actor }}</strong> · {{ \App\Models\RegistroAccion::ACCIONES[$r->accion][0] ?? $r->accion }}@if($r->objetivo) <em>{{ $r->objetivo }}</em>@endif @if($r->detalle)<span class="adm-nota">({{ $r->detalle }})</span>@endif</span>
                    <time class="adm-nota" datetime="{{ $r->created_at->toIso8601String() }}">{{ $r->created_at->locale('es')->diffForHumans() }}</time>
                </div>
            @empty
                <p class="adm-vacio">Todavía no hay acciones registradas.</p>
            @endforelse
        </section>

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
    </div>
@endsection
