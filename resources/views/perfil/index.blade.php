@extends('layouts.app')

@section('title', 'Mi perfil')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    <div class="perfil-container perfil-v3">
        <div class="pv3-grid">
        <aside class="pv3-lateral" aria-label="Datos del perfil">
            <section class="pv3-card pv3-id">
                <div class="pv3-banner" aria-hidden="true"></div>
                <div class="pv3-foto">
                    <img alt="Foto de perfil de {{ $usuario->name }}" src="{{ $usuario->foto ? Storage::url($usuario->foto) : Storage::url('default.png') }}">
                    <a href="{{ route('editar_perfil') }}" class="pv3-lapiz" aria-label="Editar perfil" title="Editar perfil">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </a>
                </div>
                <h2 class="pv3-nombre">{{ $usuario->nombre_usuario }}@if($usuario->role !== 'usuario') <span class="perfil-rol">{{ $usuario->role === 'admin' ? 'Admin' : 'Gestor' }}</span>@endif</h2>
                @if($usuario->frase)
                    <p class="pv3-frase">“{{ $usuario->frase }}”</p>
                @endif
                <p class="pv3-meta">Miembro desde {{ $usuario->created_at->locale('es')->translatedFormat('F \d\e Y') }}</p>

                <ul class="pv3-numeros" aria-label="Resumen de tu actividad">
                    <li><strong>{{ $colecciones[0]['total'] }}</strong><span>películas</span></li>
                    <li><strong>{{ $colecciones[1]['total'] }}</strong><span>series</span></li>
                    <li><strong>{{ $colecciones[2]['total'] }}</strong><span>videojuegos</span></li>
                </ul>
                @if($generoFavorito)
                    <p class="pv3-genero">Género favorito: <strong>{{ $generoFavorito }}</strong></p>
                @endif

                <nav class="pv3-enlaces" aria-label="Accesos del perfil">
                    <a href="{{ route('logros_perfil') }}"><span aria-hidden="true">🏆</span> <span class="pv3-enlace-texto"><strong>{{ collect($logros)->where('conseguido', true)->count() }}/{{ count($logros) }}</strong> logros</span></a>
                    <a href="{{ route('estadisticas_perfil') }}"><span aria-hidden="true">📊</span> <span class="pv3-enlace-texto">Estadísticas</span></a>
                    <a href="{{ route('usuarios_buscar', ['vista' => 'seguidores']) }}"><span aria-hidden="true">👥</span> <span class="pv3-enlace-texto">Seguidores</span> <strong>{{ $usuario->seguidores()->count() }}</strong></a>
                    <a href="{{ route('usuarios_buscar', ['vista' => 'siguiendo']) }}"><span aria-hidden="true">➡️</span> <span class="pv3-enlace-texto">Siguiendo</span> <strong>{{ $usuario->siguiendo()->count() }}</strong></a>
                </nav>

                @if($usuario->biografia)
                    <div class="pv3-bio">
                        <h3>Biografía</h3>
                        <p>{{ $usuario->biografia }}</p>
                    </div>
                @endif
            </section>

        <section class="perfil-seccion meta-anual pv3-card" aria-labelledby="titulo-meta">
            <div class="cabecera-seccion"><h3 id="titulo-meta">Meta de {{ now()->year }}</h3></div>
            @if($meta)
                <div class="meta-cuerpo">
                    <p class="meta-cifras"><strong>{{ $meta['vistas'] }}</strong> de {{ $meta['meta'] }} películas</p>
                    <div class="progreso-barra" role="progressbar" aria-label="Meta anual de películas" aria-valuemin="0" aria-valuemax="{{ $meta['meta'] }}" aria-valuenow="{{ min($meta['vistas'], $meta['meta']) }}" aria-valuetext="{{ $meta['vistas'] }} de {{ $meta['meta'] }} películas">
                        <span style="width: {{ $meta['porcentaje'] }}%"></span>
                    </div>
                    <p class="meta-estado meta-{{ $meta['ritmo'] }}">
                        @if($meta['ritmo'] === 'cumplida')
                            ¡Meta cumplida! 🎉
                        @elseif($meta['ritmo'] === 'al_dia')
                            Vas al día{{ $meta['diferencia'] > 0 ? ', con ' . $meta['diferencia'] . ' de ventaja' : '' }}. Te faltan {{ $meta['restantes'] }}.
                        @else
                            Vas {{ $meta['diferencia'] }} {{ $meta['diferencia'] === 1 ? 'película' : 'películas' }} por detrás del ritmo. Te faltan {{ $meta['restantes'] }}.
                        @endif
                    </p>
                </div>
            @else
                <p class="vacio-pestana">Aún no te has marcado ninguna meta para este año.</p>
            @endif
            <form action="{{ route('guardar_meta') }}" method="POST" class="meta-form">
                @csrf
                @method('PUT')
                <label for="meta_peliculas">{{ $meta ? 'Cambiar meta' : 'Películas que quieres ver' }}</label>
                <input type="number" id="meta_peliculas" name="meta_peliculas" min="1" max="1000" inputmode="numeric" value="{{ old('meta_peliculas', $meta['meta'] ?? '') }}" placeholder="Ej. 50">
                <button type="submit">Guardar</button>
                @error('meta_peliculas')<span class="meta-error" role="alert">{{ $message }}</span>@enderror
            </form>
        </section>
        </aside>

        <div class="pv3-principal">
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

    @if($paraTi->isNotEmpty())
        <section class="perfil-seccion para-ti" aria-labelledby="titulo-para-ti">
            <div class="cabecera-seccion">
                <h3 id="titulo-para-ti">Para ti</h3>
                <a href="{{ route('recomendaciones') }}" class="ver-todas">Ver más ›</a>
            </div>
            <div class="para-ti-carrusel" data-carrusel>
                <button type="button" class="para-ti-flecha izquierda" data-carrusel-flecha="-1" aria-label="Ver anteriores" hidden><span aria-hidden="true">‹</span></button>
                <ul class="para-ti-fila" data-carrusel-fila>
                    @foreach($paraTi as $r)
                        <li>
                            <a class="para-ti-item" href="{{ $r['url'] }}">
                                <img src="{{ $r['poster'] ?? asset('images/no-poster.png') }}" alt="" loading="lazy">
                                <span class="para-ti-tipo">{{ $r['tipo'] }}</span>
                                <span class="para-ti-nombre">{{ $r['titulo'] }}</span>
                                @if(!empty($r['nota']))<span class="para-ti-nota"><span aria-hidden="true">★</span> {{ number_format($r['nota'], 1) }}</span>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                <button type="button" class="para-ti-flecha derecha" data-carrusel-flecha="1" aria-label="Ver más" hidden><span aria-hidden="true">›</span></button>
            </div>
        </section>
        <script src="{{ asset('assets/js/pages/detalle/carrusel.js') }}" defer></script>
    @endif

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
        </div>
        </div>
    </div>
@endsection
