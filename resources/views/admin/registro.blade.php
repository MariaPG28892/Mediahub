@extends('layouts.app')

@section('title', 'Registro de acciones')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    @php $acciones = \App\Models\RegistroAccion::ACCIONES; @endphp
    <div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm">
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Registro de acciones</h2>
                <p class="adm-sub">Quién hizo qué en el panel · {{ $registros->total() }} {{ $registros->total() === 1 ? 'registro' : 'registros' }}</p>
            </div>
            <div class="adm-cab-acciones">
                <a href="{{ route('admin_exportar_registro') }}" class="adm-exportar"><i class="fas fa-file-excel" aria-hidden="true"></i> Exportar</a>
                <a href="{{ route('admin_index') }}" class="gestor-atras">Volver al panel</a>
            </div>
        </header>

        <nav class="adm-filtros" aria-label="Filtrar por acción">
            <a href="{{ route('admin_registro') }}" class="adm-filtro {{ $accion ? '' : 'activo' }}" @if(!$accion) aria-current="true" @endif>Todas</a>
            @foreach($acciones as $clave => [$texto, $icono])
                <a href="{{ route('admin_registro', ['accion' => $clave]) }}" class="adm-filtro {{ $accion === $clave ? 'activo' : '' }}" @if($accion === $clave) aria-current="true" @endif>
                    <i class="{{ $icono }}" aria-hidden="true"></i> {{ $texto }}
                </a>
            @endforeach
        </nav>

        <div class="adm-usuarios-lista">
            @forelse($registros as $r)
                @php [$texto, $icono] = $acciones[$r->accion] ?? [$r->accion, 'fas fa-circle']; @endphp
                <article class="adm-u adm-registro">
                    <div class="adm-u-info">
                        <span class="adm-registro-icono"><i class="{{ $icono }}" aria-hidden="true"></i></span>
                        <div class="adm-u-texto">
                            <strong>{{ $r->actor }} · {{ $texto }}</strong>
                            @if($r->objetivo || $r->detalle)
                                <span class="adm-nota">{{ $r->objetivo }}@if($r->objetivo && $r->detalle) · @endif{{ $r->detalle }}</span>
                            @endif
                        </div>
                    </div>
                    <time class="adm-nota" datetime="{{ $r->created_at->toIso8601String() }}" title="{{ $r->created_at->format('d/m/Y H:i') }}">{{ $r->created_at->format('d/m/Y H:i') }} · {{ $r->created_at->locale('es')->diffForHumans() }}</time>
                </article>
            @empty
                <p class="adm-vacio">Todavía no hay acciones registradas.</p>
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $registros->links('pagination::bootstrap-4') }}
        </div>
    </div>
    </div>
@endsection
