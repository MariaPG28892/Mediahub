@extends('layouts.app')

@section('title', 'Mi perfil')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    <div class="perfil-container">
        {{--PERFIL--}}
        <div class="perfil-card">
            <div class="perfil-foto">
                <img alt="Foto de perfil de {{ $usuario->name }}" src="{{ $usuario->foto ? Storage::url($usuario->foto) : Storage::url('default.png') }}">
            </div>

            <div class="perfil-info">
                <h2>{{ $usuario->nombre_usuario }}@if($usuario->role !== 'usuario') <span class="perfil-rol">{{ $usuario->role === 'admin' ? 'Admin' : 'Gestor' }}</span>@endif</h2>
                <p>{{ $usuario->email }}</p>
                <ul class="perfil-stats" aria-label="Resumen de tu actividad">
                    <li><strong>{{ $colecciones[0]['total'] }}</strong> películas</li>
                    <li><strong>{{ $colecciones[1]['total'] }}</strong> series</li>
                    <li><strong>{{ $colecciones[2]['total'] }}</strong> videojuegos</li>
                </ul>

                @if($usuario->biografia)
                    <h3>Biografía</h3>
                    <p>{{ $usuario->biografia }}</p>
                @endif
                <nav class="perfil-acciones" aria-label="Acciones del perfil">
                    <a href="{{ route('editar_perfil') }}" class="btn-editar">Editar perfil</a>
                    <a href="{{ route('recomendaciones') }}" class="btn-recomendaciones">Recomendaciones</a>
                    <a href="{{ route('estadisticas_perfil') }}" class="btn-recomendaciones">Estadísticas</a>

                    @if($usuario->role === 'gestor')
                        <a href="{{ route('gestor_index') }}" class="btn-gestor">Panel de gestor</a>
                    @endif

                    @if($usuario->role === 'admin')
                        <a href="{{ route('admin_index') }}" class="btn-admin">Panel de admin</a>
                    @endif
                </nav>
            </div>
        </div>

        @if($seguirViendo->isNotEmpty())
            <section class="perfil-seccion seguir-viendo" aria-labelledby="titulo-seguir-viendo">
                <div class="cabecera-seccion"><h3 id="titulo-seguir-viendo">Seguir viendo</h3></div>
                <ul class="seguir-lista">
                    @foreach($seguirViendo as $s)
                        <li>
                            <a href="{{ $s['url'] }}" class="seguir-item">
                                <img alt="" loading="lazy" src="{{ $s['poster'] }}">
                                <span class="seguir-cuerpo">
                                    <strong>{{ $s['titulo'] }}</strong>
                                    @if($s['siguiente'])
                                        <small>Siguiente: {{ $s['siguiente'] }}</small>
                                    @endif
                                    @if($s['total'] > 0)
                                        @include('layouts.barra-progreso', ['vistos' => $s['vistos'], 'total' => $s['total'], 'etiqueta' => 'Progreso de ' . $s['titulo']])
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- PELÍCULAS, SERIES Y VIDEOJUEGOS: tarjeta resumen (el listado completo está en "Mis listas") --}}
        <div class="coleccion-grid">
            @foreach($colecciones as $c)
                <section class="coleccion" aria-labelledby="coleccion-{{ $loop->index }}">
                    <div class="coleccion-cabecera">
                        <h3 id="coleccion-{{ $loop->index }}">{{ $c['titulo'] }}</h3>
                        <a href="{{ $c['ruta'] }}" class="coleccion-ver">Ver todas ›</a>
                    </div>
                    <ul class="coleccion-estados">
                        @foreach($c['estados'] as $e)
                            <li><a href="{{ $e['url'] }}"><strong>{{ $e['n'] }}</strong> {{ $e['texto'] }}</a></li>
                        @endforeach
                    </ul>
                    @if($c['ultimos']->isEmpty())
                        <p class="vacio-pestana">Aún no has añadido nada.</p>
                    @else
                        <ul class="coleccion-tira" aria-label="Últimos añadidos">
                            @foreach($c['ultimos'] as $t)
                                <li>
                                    <a href="{{ $t['url'] }}" title="{{ $t['titulo'] }}">
                                        <img alt="Póster de {{ $t['titulo'] }}" loading="lazy" src="{{ $t['poster'] }}">
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>

    <section class="perfil-seccion resumen-resenas" aria-labelledby="titulo-resumen-resenas">
        <div class="cabecera-seccion">
            <h3 id="titulo-resumen-resenas">Mis reseñas</h3>
        </div>
        <ul class="resumen-resenas-lista">
            @foreach([
                ['clave' => 'peliculas', 'texto' => 'Películas', 'ruta' => 'index_resena'],
                ['clave' => 'series', 'texto' => 'Series', 'ruta' => 'index_resena_serie'],
                ['clave' => 'videojuegos', 'texto' => 'Videojuegos', 'ruta' => 'index_videojuegos_resena'],
            ] as $r)
                @php($datos = $resumenResenas[$r['clave']])
                <li>
                    <a href="{{ route($r['ruta']) }}" class="resumen-resena">
                        <span class="resumen-resena-n">{{ $datos['total'] }}</span>
                        <span class="resumen-resena-texto">
                            <strong>{{ $r['texto'] }}</strong>
                            <small>
                                @if($datos['total'] === 0)
                                    Aún sin reseñas
                                @elseif($datos['pendientes'] > 0)
                                    {{ $datos['pendientes'] }} {{ $datos['pendientes'] === 1 ? 'pendiente' : 'pendientes' }} de aprobación
                                @else
                                    {{ $datos['total'] === 1 ? 'Publicada' : 'Todas publicadas' }}
                                @endif
                            </small>
                        </span>
                        <span class="resumen-resena-flecha" aria-hidden="true">›</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    @if($actividadReciente->isNotEmpty())
        <section class="perfil-seccion actividad" aria-labelledby="titulo-actividad">
            <div class="cabecera-seccion"><h3 id="titulo-actividad">Actividad reciente</h3></div>
            <ol class="actividad-lista">
                @foreach($actividadReciente as $a)
                    <li>
                        <span class="actividad-icono" aria-hidden="true">{{ $a['icono'] }}</span>
                        <span class="actividad-texto">{{ $a['texto'] }} <a href="{{ $a['url'] }}">{{ $a['titulo'] }}</a>{{ $a['extra'] }}</span>
                        <time datetime="{{ $a['iso'] }}">{{ $a['cuando'] }}</time>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    <form action="{{ route('perfil_eliminar') }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar tu cuenta? Esta acción no se puede deshacer.')">
        @csrf
        @method('DELETE')

        <button type="submit" class="btn-borrar">
            Eliminar cuenta
        </button>
    </form>
    </div>
@endsection