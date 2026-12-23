@extends('layouts.app')

@section('title', 'Perfil de ' . $usuario->nombre_usuario)

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    <div class="perfil-container">
        <div class="perfil-card">
            <div class="perfil-foto">
                <img alt="Foto de perfil de {{ $usuario->nombre_usuario }}" src="{{ $usuario->foto ? Storage::url($usuario->foto) : Storage::url('default.png') }}">
            </div>
            <div class="perfil-info">
                <h2>{{ $usuario->nombre_usuario }}@if($usuario->role !== 'usuario') <span class="perfil-rol">{{ $usuario->role === 'admin' ? 'Admin' : 'Gestor' }}</span>@endif</h2>
                @if($esPublico && $usuario->frase)
                    <p class="perfil-frase">“{{ $usuario->frase }}”</p>
                @endif
                <p class="perfil-meta">Miembro desde {{ $usuario->created_at->locale('es')->translatedFormat('F \d\e Y') }}</p>
                <p class="perfil-meta seguimiento-cifras"><strong>{{ $numSeguidores }}</strong> {{ $numSeguidores === 1 ? 'seguidor' : 'seguidores' }} · <strong>{{ $numSiguiendo }}</strong> siguiendo</p>
                @if($loSigo)
                    <form method="POST" action="{{ route('dejar_seguir_usuario', $usuario->id) }}" class="seguimiento-form">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-seguir btn-seguir-activo" aria-label="Dejar de seguir a {{ $usuario->nombre_usuario }}"><i class="fas fa-user-check" aria-hidden="true"></i> Siguiendo</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('seguir_usuario', $usuario->id) }}" class="seguimiento-form">
                        @csrf
                        <button type="submit" class="btn-seguir" aria-label="Seguir a {{ $usuario->nombre_usuario }}"><i class="fas fa-user-plus" aria-hidden="true"></i> Seguir</button>
                    </form>
                @endif

                @if($esPublico)
                    <ul class="perfil-stats" aria-label="Resumen de su actividad">
                        <li><strong>{{ $datos['totales']['peliculas'] }}</strong> películas</li>
                        <li><strong>{{ $datos['totales']['series'] }}</strong> series</li>
                        <li><strong>{{ $datos['totales']['videojuegos'] }}</strong> videojuegos</li>
                        @if($datos['generoFavorito'])
                            <li>Género favorito: <strong>{{ $datos['generoFavorito'] }}</strong></li>
                        @endif
                        <li class="perfil-stat-logros"><span aria-hidden="true">🏆</span> <strong>{{ $datos['logrosConseguidos']->count() }}/{{ $datos['logrosTotal'] }}</strong> logros</li>
                    </ul>
                    @if($usuario->biografia)
                        <h3>Biografía</h3>
                        <p>{{ $usuario->biografia }}</p>
                    @endif
                @endif
            </div>
        </div>

        @if(!$esPublico)
            <p class="perfil-privado"><i class="fas fa-lock" aria-hidden="true"></i> Este perfil es privado.@if($datos) <span>(Lo ves porque eres parte del equipo de moderación.)</span>@endif</p>
        @endif

        @if($datos)
            @foreach($datos['favoritos'] as $grupo)
                @if($grupo['items']->isNotEmpty())
                    <section class="perfil-seccion" aria-labelledby="fav-{{ $loop->index }}">
                        <div class="cabecera-seccion"><h3 id="fav-{{ $loop->index }}">{{ $grupo['titulo'] }}</h3></div>
                        <ul class="coleccion-tira publico-tira">
                            @foreach($grupo['items'] as $t)
                                <li>
                                    <a href="{{ $t['url'] }}" title="{{ $t['titulo'] }}">
                                        <img alt="Póster de {{ $t['titulo'] }}" loading="lazy" src="{{ $t['poster'] }}">
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            @endforeach

            @if($listas && $listas->isNotEmpty())
                <section class="perfil-seccion" aria-labelledby="titulo-listas-publicas">
                    <div class="cabecera-seccion"><h3 id="titulo-listas-publicas">Listas</h3></div>
                    <div class="publico-listas">
                        @foreach($listas as $l)
                            <article class="publico-lista">
                                <header>
                                    <strong>{{ $l['nombre'] }}</strong>
                                    <span class="publico-resena-tipo">{{ $l['tipo'] }}</span>
                                    <span class="publico-lista-total">{{ $l['total'] }} {{ $l['total'] === 1 ? 'título' : 'títulos' }}</span>
                                </header>
                                @if($l['items']->isNotEmpty())
                                    <ul class="coleccion-tira publico-tira">
                                        @foreach($l['items'] as $t)
                                            <li><a href="{{ $t['url'] }}" title="{{ $t['titulo'] }}"><img alt="Póster de {{ $t['titulo'] }}" loading="lazy" src="{{ $t['poster'] }}"></a></li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="publico-lista-vacia">Esta lista todavía está vacía.</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @elseif($hayListasPublicas)
                <p class="perfil-privado"><i class="fas fa-list" aria-hidden="true"></i> {{ $usuario->nombre_usuario }} tiene listas públicas. <span>Síguele para verlas.</span></p>
            @endif

            @if($datos['resenas']->isNotEmpty())
                <section class="perfil-seccion" aria-labelledby="titulo-resenas-publicas">
                    <div class="cabecera-seccion"><h3 id="titulo-resenas-publicas">Reseñas</h3></div>
                    <div class="publico-resenas">
                        @foreach($datos['resenas'] as $r)
                            <article class="publico-resena">
                                <header>
                                    <span class="publico-resena-tipo"><i class="{{ $r['icono'] }}" aria-hidden="true"></i> {{ $r['tipo'] }}</span>
                                    @if($r['url'])<a href="{{ $r['url'] }}"><strong>{{ $r['titulo'] }}</strong></a>@else<strong>{{ $r['titulo'] }}</strong>@endif
                                    <time datetime="{{ $r['fecha']->toDateString() }}">{{ $r['fecha']->locale('es')->diffForHumans() }}</time>
                                </header>
                                @if($r['spoiler'])
                                    <details class="resena-spoiler">
                                        <summary><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> Contiene spoilers. Pulsa para leerla</summary>
                                        <p>{{ $r['texto'] }}</p>
                                    </details>
                                @else
                                    <p>{{ $r['texto'] }}</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($datos['logrosConseguidos']->isNotEmpty())
                <section class="perfil-seccion" aria-labelledby="titulo-logros-publicos">
                    <div class="cabecera-seccion"><h3 id="titulo-logros-publicos">Logros</h3></div>
                    <ul class="publico-logros">
                        @foreach($datos['logrosConseguidos'] as $l)
                            <li title="{{ $l['descripcion'] }}"><span aria-hidden="true">{{ $l['icono'] }}</span> {{ $l['titulo'] }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if($datos['favoritos'][0]['items']->isEmpty() && $datos['favoritos'][1]['items']->isEmpty() && $datos['favoritos'][2]['items']->isEmpty() && $datos['resenas']->isEmpty() && $datos['logrosConseguidos']->isEmpty() && (! $listas || $listas->isEmpty()) && ! $hayListasPublicas)
                <p class="perfil-privado">Todavía no hay nada que mostrar en este perfil.</p>
            @endif
        @endif
    </div>
@endsection
