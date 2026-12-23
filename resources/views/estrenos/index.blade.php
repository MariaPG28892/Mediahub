@extends('layouts.app')

@section('title', 'Próximos estrenos')
@section('tiene_h1', '1')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-secciones.css') }}">
@endsection

@php
    // formulario de "añadir a pendientes" de cada tipo
    $formulario = match ($seccion) {
        'peliculas' => ['route' => 'guardar_estado_pelicula', 'campo' => 'pelicula_id'],
        'series' => ['route' => 'guardar_estado_serie', 'campo' => 'serie_id'],
        default => ['route' => 'guardar_estado_videojuego', 'campo' => 'videojuego_id'],
    };
@endphp

@section('content')
    <div class="estrenos">
        <header class="estrenos-cabecera">
            <h1 class="estrenos-titulo">Próximos estrenos</h1>
            <p class="estrenos-sub">Lo que llega en los próximos meses. Añádelo a pendientes para no perdértelo.</p>
            <nav class="estrenos-tabs" aria-label="Tipo de estreno">
                @foreach($tipos as $clave => $texto)
                    <a href="{{ route('estrenos', ['tipo' => $clave]) }}" @class(['estrenos-tab', 'activa' => $seccion === $clave]) @if($seccion === $clave) aria-current="page" @endif>{{ $texto }}</a>
                @endforeach
            </nav>
        </header>

        @forelse($meses as $mes)
            <section class="estrenos-mes" aria-labelledby="mes-{{ $loop->index }}">
                <h2 class="estrenos-mes-titulo" id="mes-{{ $loop->index }}">{{ $mes['titulo'] }}</h2>
                <ul class="estrenos-grid">
                    @foreach($mes['items'] as $item)
                        <li class="estreno">
                            <a class="estreno-enlace" href="{{ $item['href'] }}">
                                <span @class(['estreno-poster', 'estreno-poster-juego' => $seccion === 'videojuegos'])>
                                    <img src="{{ $item['img'] }}" alt="" loading="lazy">
                                    <time class="estreno-fecha" datetime="{{ $item['fecha'] }}">
                                        <span class="sr-only">Estreno: {{ $item['fechaLarga'] }}. </span>
                                        <span aria-hidden="true"><strong>{{ $item['dia'] }}</strong>{{ $item['mes'] }}</span>
                                    </time>
                                </span>
                                <span class="estreno-nombre">{{ $item['titulo'] }}</span>
                            </a>
                            @if(!empty($item['texto']))
                                <p class="estreno-texto">{{ \Illuminate\Support\Str::limit($item['texto'], 95) }}</p>
                            @endif
                            @if($item['pendiente'])
                                <span class="estreno-pendiente"><i class="fas fa-check" aria-hidden="true"></i> En tus pendientes</span>
                            @else
                                <form method="POST" action="{{ route($formulario['route']) }}">
                                    @csrf
                                    <input type="hidden" name="{{ $formulario['campo'] }}" value="{{ $item['id'] }}">
                                    <input type="hidden" name="estado" value="pendiente">
                                    <input type="hidden" name="volver" value="1">
                                    <button type="submit" class="estreno-btn">
                                        <i class="fas fa-bookmark" aria-hidden="true"></i> Añadir a pendientes<span class="sr-only">: {{ $item['titulo'] }}</span>
                                    </button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="estrenos-vacio">No hemos encontrado estrenos próximos ahora mismo. Inténtalo de nuevo más tarde.</p>
        @endforelse
    </div>
@endsection
