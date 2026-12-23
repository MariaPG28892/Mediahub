{{--
    Cabecera de las fichas de película, serie y videojuego.
    Parámetros: $trailer (clave de YouTube o null), $titulo, $fondo (url o null), $fecha, $nota, $notaMax, $generos (array de textos), $datos (array de textos extra)
--}}
@php
    $generos = array_values(array_filter($generos ?? []));
    $datos = array_values(array_filter($datos ?? []));
@endphp
<header class="detalle-hero">
    @if(!empty($fondo))
        <img class="detalle-hero-fondo" src="{{ $fondo }}" alt="" loading="eager">
    @endif
    @if(!empty($trailer))
        <button type="button" class="detalle-trailer-btn" data-trailer="{{ $trailer }}" aria-label="Ver tráiler de {{ $titulo }}">
            <span class="trailer-play" aria-hidden="true"><i class="fas fa-play"></i></span>
            <span class="trailer-texto" aria-hidden="true">Ver tráiler</span>
        </button>
    @endif
    <div class="detalle-hero-contenido">
        <h1 class="detalle-media-titulo">{{ $titulo }}</h1>
        <ul class="detalle-hero-datos">
            <li class="dato-nota">
                <i class="fas fa-star" aria-hidden="true"></i>
                <span class="sr-only">Puntuación global:</span>
                {{ number_format((float) ($nota ?? 0), 1) }}<span class="dato-max">/{{ $notaMax }}</span>
            </li>
            <li><span class="sr-only">Fecha:</span> {{ $fecha ?: 'N/A' }}</li>
            @foreach($datos as $dato)
                <li>{{ $dato }}</li>
            @endforeach
        </ul>
        @if(count($generos))
            <div class="contenedor-generos">
                <span class="sr-only">Géneros:</span>
                @foreach($generos as $genero)
                    <span class="genero-etiqueta">{{ $genero }}</span>
                @endforeach
            </div>
        @endif
    </div>
</header>
