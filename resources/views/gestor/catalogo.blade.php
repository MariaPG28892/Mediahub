@extends('layouts.app')

@section('title', 'Gestión del catálogo')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    @php $volver = auth()->user()->role === 'admin' ? route('admin_index') : route('gestor_index'); @endphp
    <div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm">
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Gestión del catálogo</h2>
                <p class="adm-sub">{{ $titulos->total() }} {{ $titulos->total() === 1 ? 'título encontrado' : 'títulos encontrados' }} · {{ $ocultosTotal }} {{ $ocultosTotal === 1 ? 'oculto' : 'ocultos' }} de este tipo</p>
            </div>
            <a href="{{ $volver }}" class="gestor-atras">Volver al panel</a>
        </header>

        <nav class="adm-filtros" aria-label="Tipo de contenido">
            @foreach($tipos as $clave => $cfg)
                <a href="{{ route('catalogo_gestion', ['tipo' => $clave]) }}" class="adm-filtro {{ $tipo === $clave ? 'activo' : '' }}" @if($tipo === $clave) aria-current="true" @endif>
                    <i class="{{ $cfg[7] }}" aria-hidden="true"></i> {{ $cfg[8] }} <span>{{ $totales[$clave] }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('catalogo_gestion') }}" class="adm-buscador" role="search">
            <input type="hidden" name="tipo" value="{{ $tipo }}">
            <label for="buscar" class="visualmente-oculto">Buscar en el catálogo</label>
            <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" placeholder="Buscar por título…" autocomplete="off">
            <label for="estado" class="visualmente-oculto">Estado</label>
            <select id="estado" name="estado" class="adm-select">
                <option value="">Todos</option>
                <option value="visibles" @selected($estado === 'visibles')>Solo visibles</option>
                <option value="ocultos" @selected($estado === 'ocultos')>Solo ocultos</option>
            </select>
            <button type="submit" class="gestor-btn gestor-btn-azul"><i class="fas fa-search" aria-hidden="true"></i> Buscar</button>
            @if($buscar !== '' || $estado)
                <a href="{{ route('catalogo_gestion', ['tipo' => $tipo]) }}" class="adm-limpiar">Limpiar</a>
            @endif
        </form>

        <div class="adm-ocultos">
            @forelse($titulos as $t)
                <article @class(['adm-oculto', 'adm-cat-oculto' => $t->oculto])>
                    <img alt="" loading="lazy" src="{{ $t->imagen }}" class="adm-oculto-img">
                    <div class="adm-oculto-texto">
                        <strong>{{ $t->nombre_mostrado }}</strong>
                        <span class="adm-nota">
                            {{ $t->n_resenas }} {{ $t->n_resenas === 1 ? 'reseña' : 'reseñas' }}
                            @if($t->n_pendientes) · <span class="adm-cat-pend">{{ $t->n_pendientes }} por moderar</span>@endif
                        </span>
                        @if($t->oculto)<span class="adm-chip adm-chip-rojo">Oculto</span>@endif
                    </div>
                    <div class="adm-cat-acciones">
                        <a href="{{ route($rutaFicha, $t->api) }}" class="gestor-btn gestor-btn-azul"><i class="fas fa-external-link-alt" aria-hidden="true"></i> Ver ficha</a>
                        <form method="POST" action="{{ route($t->oculto ? $rutaMostrar : $rutaOcultar) }}">
                            @csrf
                            <input type="hidden" name="{{ $campoForm }}" value="{{ $t->api }}">
                            @if($t->oculto)
                                <button type="submit" class="gestor-btn gestor-btn-aprobar"><i class="fas fa-eye" aria-hidden="true"></i> Mostrar</button>
                            @else
                                <button type="submit" class="gestor-btn gestor-btn-rechazar" onclick="return confirm('¿Ocultar este título del catálogo?')"><i class="fas fa-eye-slash" aria-hidden="true"></i> Ocultar</button>
                            @endif
                        </form>
                    </div>
                </article>
            @empty
                <p class="adm-vacio">No hay títulos que coincidan.</p>
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $titulos->links('pagination::bootstrap-4') }}
        </div>
    </div>
    </div>
@endsection
