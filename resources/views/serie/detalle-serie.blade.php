@extends('layouts.app')

@section('title', 'Detalle Serie')
@section('tiene_h1', '1')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-secciones.css') }}">
@endsection

@section('content')
    <div class="detalle-media-container">
        @if(Auth::user()->role === 'gestor' || Auth::user()->role === 'admin')
            @if($oculta)
                {{-- MOSTRAR --}}
                <form method="POST" action="{{ route('serie_mostrar') }}">
                    @csrf
                    <input type="hidden" name="serie_id" value="{{ $serie['id'] }}">
                    <button class="gestor-boton">
                        Mostrar
                    </button>
                </form>
            @else
                {{-- OCULTAR --}}
                <form method="POST" action="{{ route('serie_ocultar') }}">
                    @csrf
                    <input type="hidden" name="serie_id" value="{{ $serie['id'] }}">
                    <button class="gestor-boton">
                        Ocultar
                    </button>
                </form>
            @endif
        @endif
        @include('layouts.cabecera-detalle', [
            'trailer' => $trailer ?? null,
            'titulo' => $serie['name'],
            'fondo' => !empty($serie['backdrop_path']) ? 'https://image.tmdb.org/t/p/w1280' . $serie['backdrop_path'] : null,
            'fecha' => $serie['first_air_date'] ?? null,
            'nota' => $serie['vote_average'] ?? 0,
            'notaMax' => 10,
            'generos' => ($serieBD && $generosBD->count())
                ? collect($generosBD)->all()
                : collect($serie['genres'] ?? [])->pluck('name')->all(),
            'datos' => [],
        ])
        <div class="detalle-media-layout">
            {{--IZQUIERDA--}}
            <div class="detalle-media-izquierda">
                <div class="detalle-media-poster-serie">
                    <img alt="Póster de {{ $serie['name'] ?? 'la serie' }}" src="https://image.tmdb.org/t/p/w500{{ $serie['poster_path'] }}">
                </div>
                {{--ESTADO --}}
                <div class="detalle-media-actions">
                    <form method="POST" action="{{ route('guardar_estado_serie') }}">
                        @csrf
                        <input type="hidden" name="serie_id" value="{{ $serie['id'] }}">

                        <button class="detalle-media-btn {{ ($estado ?? null) == 'pendiente' ? 'active' : '' }}" name="estado" value="pendiente">
                            <i class="fas fa-bookmark"></i> Pendiente
                        </button>

                        <button class="detalle-media-btn {{ ($estado ?? null) == 'vista' ? 'active' : '' }}" name="estado" value="vista">
                            <i class="fas fa-check"></i> Vista
                        </button>

                        <button class="detalle-media-btn {{ ($estado ?? null) == 'favorito' ? 'active' : '' }}" name="estado" value="favorito">
                            <i class="fas fa-heart"></i> Favorito
                        </button>
                    </form>
                </div>
            </div>

            {{-- DERECHA--}}
            <div class="detalle-media-derecha">
                <div class="detalle-media-box">
                    {{-- SINOPSIS --}}
                    <p class="detalle-media-label">Sinopsis</p>
                    <p class="detalle-media-text">{{ $serie['overview'] }}</p>
                    @include('layouts.ficha-datos', ['items' => ['Creada por' => $creadores]])
                    @include('layouts.donde-ver', ['proveedores' => $proveedores ?? null])
                    {{-- ESTADO EMISIÓN --}}
                    <p class="detalle-media-label">Estado de emisión</p>
                    <p class="detalle-media-text">{{ match ($serie['status'] ?? null) {
                        'Returning Series' => 'En emisión',
                        'Ended' => 'Finalizada',
                        'Canceled' => 'Cancelada',
                        'In Production' => 'En producción',
                        'Planned' => 'Planificada',
                        null => 'Desconocido',
                        default => $serie['status'],
                    } }}</p>
                    {{-- INFORMACION --}}
                    <div class="detalle-media-inline-info">
                        <div class="detalle-media-info-item">
                            <p class="detalle-media-label">Temporadas</p>
                            <p class="detalle-media-text">{{ $serie['number_of_seasons'] ?? 'N/A' }}</p>
                        </div>
                        <div class="detalle-media-info-item">
                            <p class="detalle-media-label">Episodios</p>
                            <p class="detalle-media-text">{{ $serie['number_of_episodes'] ?? 'N/A' }}</p>
                        </div>
                        <div class="detalle-media-info-item">
                            <p class="detalle-media-label">Último episodio</p>
                            <p class="detalle-media-text">{{ $serie['last_air_date'] ?? 'N/A' }}</p>
                        </div>
                    </div>
                    {{--PUNTUACIÓN Y LISTA--}}
                    <div class="detalle-media-rating-grid">
                        {{--PUNTUACION--}}
                        <div class="detalle-media-rating-box">
                            <p class="detalle-media-label">Tu puntuación</p>
                            <form method="POST" action="{{ route('guardar_rating_serie') }}">
                                @csrf
                                <input type="hidden" name="serie_id" value="{{ $serie['id'] }}">
                                <div class="detalle-media-estrellas">
                                    @for ($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="star{{ $i }}" name="puntuacion" value="{{ $i }}"
                                            {{ (int)$puntuacion === $i ? 'checked' : '' }}>
                                        <label for="star{{ $i }}"><i class="fas fa-star"></i></label>
                                    @endfor
                                </div>
                                <button class="detalle-media-btn-primary">
                                    Guardar puntuación
                                </button>
                            </form>
                        </div>
                        {{-- LISTA --}}
                        <div class="detalle-media-list-box">
                            <p class="detalle-media-label">Añadir a lista</p>
                            <form action="{{ route('serie_guardar_lista') }}" method="POST">
                                @csrf
                                <input type="hidden" name="serie_id" value="{{ $serie['id'] }}">
                                <div class="detalle-media-list-row">
                                    <select name="lista_id" aria-label="Elegir lista" class="detalle-media-select" required>
                                        <option value="">Selecciona...</option>
                                        @foreach($listas as $lista)
                                            <option value="{{ $lista->id }}">
                                                {{ $lista->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="detalle-media-btn-primary">
                                        Añadir a lista
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    {{-- TEMPORADAS --}}
                    @if($temporadas->isNotEmpty())
                        <div class="detalle-media-section" id="seguimiento">
                            <p class="detalle-media-label">Temporadas y seguimiento</p>
                            @include('layouts.barra-progreso', [
                                'vistos' => $seguimiento['vistosTotal'], 'total' => $seguimiento['total'], 'etiqueta' => 'Progreso de la serie', 'grande' => true,
                            ])
                            <p class="seguimiento-siguiente">
                                @if($seguimiento['siguiente'])
                                    <i class="fas fa-forward" aria-hidden="true"></i>
                                    Siguiente por ver: <strong>Temporada {{ $seguimiento['siguiente']['temporada'] }} · Episodio {{ $seguimiento['siguiente']['episodio'] }}</strong>
                                @elseif($seguimiento['total'] > 0)
                                    <i class="fas fa-check-circle" aria-hidden="true"></i> Has visto todos los episodios.
                                @endif
                            </p>
                            <ul class="temporadas-lista">
                                @foreach($temporadas as $temporada)
                                    @php $prog = $seguimiento['porTemporada'][$temporada['numero']]; @endphp
                                    <li class="temporada-item">
                                        <img alt="" loading="lazy" src="{{ $temporada['poster'] ? 'https://image.tmdb.org/t/p/w154'.$temporada['poster'] : Storage::url('default.png') }}">
                                        <div class="temporada-cuerpo">
                                            <p class="temporada-nombre">{{ $temporada['nombre'] }}</p>
                                            <p class="temporada-meta">
                                                {{ $temporada['episodios'] }} {{ $temporada['episodios'] === 1 ? 'episodio' : 'episodios' }}@if($temporada['anio']) · {{ $temporada['anio'] }}@endif
                                            </p>
                                            @if($temporada['episodios'] > 0)
                                                @include('layouts.barra-progreso', [
                                                    'vistos' => count($prog['vistos']), 'total' => $prog['total'], 'etiqueta' => $temporada['nombre'],
                                                ])
                                                <details class="temporada-episodios">
                                                    <summary>Marcar episodios vistos</summary>
                                                    <form method="POST" action="{{ route('guardar_episodios_serie', $serie['id']) }}">
                                                        @csrf
                                                        <input type="hidden" name="temporada" value="{{ $temporada['numero'] }}">
                                                        <fieldset class="episodios-fieldset">
                                                            <legend class="sr-only">Episodios vistos de {{ $temporada['nombre'] }}</legend>
                                                            <div class="episodios-grid">
                                                                @for($e = 1; $e <= $temporada['episodios']; $e++)
                                                                    <label class="episodio-chip">
                                                                        <input type="checkbox" name="episodios[]" value="{{ $e }}" @checked(in_array($e, $prog['vistos']))>
                                                                        <span><span class="sr-only">Episodio </span>{{ $e }}</span>
                                                                    </label>
                                                                @endfor
                                                            </div>
                                                        </fieldset>
                                                        <div class="episodios-acciones">
                                                            <button type="submit" name="accion" value="guardar" class="episodios-btn episodios-btn-principal">Guardar</button>
                                                            <button type="submit" name="accion" value="todos" class="episodios-btn">Marcar toda la temporada</button>
                                                            <button type="submit" name="accion" value="ninguno" class="episodios-btn">Quitar todos</button>
                                                        </div>
                                                    </form>
                                                </details>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    {{--ACTORES--}}
                    <div class="detalle-media-section">
                        <p class="detalle-media-label">Reparto</p>
                        <div class="detalle-media-grid">
                            @foreach($actores as $actor)
                                <div class="detalle-media-card">
                                    <img alt="{{ $actor['name'] }}" loading="lazy" src="{{ $actor['profile_path'] ? 'https://image.tmdb.org/t/p/w200'.$actor['profile_path'] : Storage::url('default.png')}}">
                                    <p class="detalle-media-name">{{ $actor['name'] }}</p>
                                    <p class="detalle-media-sub">
                                        {{ $actor['character'] ?? '' }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @include('layouts.recomendadas', ['recomendadas' => $recomendadas ?? [], 'rutaDetalle' => 'ver_detalle_serie', 'campoTitulo' => 'name', 'encabezado' => 'Si te gustó esta serie'])

        @include('layouts.resenas-detalle', [
            'guardarRoute' => 'guardar_resena_serie', 'campo' => 'serie_id', 'itemId' => $serie['id'],
            'actualizarRoute' => 'actualizar_resena_serie', 'eliminarRoute' => 'eliminar_resena_serie', 'tipoTexto' => 'serie',
        ])
    </div>
    @include('layouts.visor-detalle')
@endsection