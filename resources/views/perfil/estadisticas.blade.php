@extends('layouts.app')

@section('title', 'Mis estadísticas')
@section('tiene_h1', '1')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    <div class="estadisticas">
        <header class="estadisticas-cabecera">
            <div>
                <h1 class="estadisticas-titulo">Mis estadísticas</h1>
                <p class="estadisticas-sub">Un resumen de lo que has visto, jugado y puntuado en MediaHub.</p>
            </div>
            <a href="{{ route('perfil_usuario') }}" class="estadisticas-volver"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al perfil</a>
        </header>

        @if($datos['vacio'])
            <p class="estadisticas-vacio">
                Todavía no tienes nada guardado. Marca películas, series o videojuegos como vistos, favoritos o pendientes y aquí aparecerán tus estadísticas.
            </p>
        @else
            {{-- TOTALES --}}
            <ul class="estadisticas-totales" aria-label="Totales">
                @foreach($datos['totales'] as $total)
                    <li class="estadistica-total">
                        <i class="fas {{ $total['icono'] }}" aria-hidden="true"></i>
                        <strong>{{ $total['valor'] }}</strong>
                        <span>{{ $total['texto'] }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="estadisticas-columnas">
                {{-- NOTAS --}}
                <section class="estadistica-caja" aria-labelledby="est-notas">
                    <h2 id="est-notas">Tus puntuaciones</h2>
                    @if($datos['notaMedia'] !== null)
                        <p class="estadistica-destacado">
                            <strong>{{ number_format($datos['notaMedia'], 1) }}</strong><span>/5 de nota media</span>
                            <small>en {{ $datos['totalNotas'] }} {{ $datos['totalNotas'] === 1 ? 'título puntuado' : 'títulos puntuados' }}</small>
                        </p>
                        <ul class="barras">
                            @foreach($datos['notas'] as $n)
                                <li class="barra-fila">
                                    <span class="barra-etiqueta">{{ $n['nota'] }} <i class="fas fa-star" aria-hidden="true"></i><span class="sr-only">estrellas</span></span>
                                    <span class="barra-pista" aria-hidden="true"><span class="barra-relleno" style="width: {{ $datos['totalNotas'] ? round($n['cantidad'] / $datos['totalNotas'] * 100) : 0 }}%"></span></span>
                                    <span class="barra-valor">{{ $n['cantidad'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="estadistica-nada">Aún no has puntuado nada. Puntúa con las estrellas desde cualquier ficha.</p>
                    @endif
                </section>

                {{-- GÉNEROS --}}
                <section class="estadistica-caja" aria-labelledby="est-generos">
                    <h2 id="est-generos">Tus géneros favoritos</h2>
                    @if(count($datos['generos']))
                        <ul class="barras">
                            @foreach($datos['generos'] as $g)
                                <li class="barra-fila">
                                    <span class="barra-etiqueta barra-etiqueta-ancha">{{ $g['nombre'] }}</span>
                                    <span class="barra-pista" aria-hidden="true"><span class="barra-relleno" style="width: {{ $g['porcentaje'] }}%"></span></span>
                                    <span class="barra-valor">{{ $g['cantidad'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <p class="estadistica-nota">Según lo que has marcado como visto, jugado o favorito.</p>
                    @else
                        <p class="estadistica-nada">Marca algo como visto para ver qué géneros te gustan más.</p>
                    @endif
                </section>
            </div>

            {{-- ACTIVIDAD --}}
            <section class="estadistica-caja" aria-labelledby="est-meses">
                <h2 id="est-meses">Tu actividad en los últimos 12 meses</h2>
                <ul class="columnas" aria-label="Títulos por mes">
                    @foreach($datos['meses'] as $m)
                        <li class="columna">
                            <span class="columna-valor">{{ $m['cantidad'] ?: '' }}</span>
                            <span class="columna-pista" aria-hidden="true"><span class="columna-relleno" style="height: {{ $m['cantidad'] ? max($m['porcentaje'], 6) : 0 }}%"></span></span>
                            <span class="columna-etiqueta" aria-hidden="true">{{ $m['etiqueta'] }}</span>
                            <span class="sr-only">{{ $m['completa'] }}: {{ $m['cantidad'] }} {{ $m['cantidad'] === 1 ? 'título' : 'títulos' }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="estadistica-nota">Títulos cuyo estado o puntuación cambiaste ese mes.</p>
            </section>

            {{-- MEJOR PUNTUADOS --}}
            @if(count($datos['mejores']))
                <section class="estadistica-caja" aria-labelledby="est-mejores">
                    <h2 id="est-mejores">Lo que mejor has puntuado</h2>
                    <ul class="mejores">
                        @foreach($datos['mejores'] as $m)
                            <li>
                                <a href="{{ $m['href'] }}" class="mejor">
                                    <img src="{{ $m['img'] }}" alt="" loading="lazy">
                                    <span class="mejor-titulo">{{ $m['titulo'] }}</span>
                                    <span class="mejor-tipo">{{ $m['tipo'] }} · 5 <i class="fas fa-star" aria-hidden="true"></i><span class="sr-only">estrellas</span></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif
    </div>
@endsection
