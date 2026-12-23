@extends('layouts.app')

@section('title', 'Mis logros')
@section('tiene_h1', '1')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    <div class="estadisticas">
        <header class="estadisticas-cabecera">
            <div>
                <h1 class="estadisticas-titulo">Mis logros</h1>
                <p class="estadisticas-sub">Has descubierto {{ $conseguidos->count() }} de {{ $conseguidos->count() + $bloqueados->count() }}. Los que faltan son una sorpresa: úsalos para descubrir qué hay por conseguir.</p>
            </div>
            <a href="{{ route('perfil_usuario') }}" class="estadisticas-volver"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al perfil</a>
        </header>

        <section class="logros-bloque" aria-labelledby="logros-descubiertos">
            <h2 id="logros-descubiertos">Descubiertos <span class="logros-contador">{{ $conseguidos->count() }}</span></h2>
            @if($conseguidos->isEmpty())
                <p class="estadisticas-vacio">Aún no has descubierto ninguno. Añade tu primera película, serie o videojuego para empezar.</p>
            @else
                <ul class="logros-lista">
                    @foreach($conseguidos as $l)
                        <li class="logro logro-ok">
                            <span class="logro-icono" aria-hidden="true">{{ $l['icono'] }}</span>
                            <span class="logro-texto">
                                <strong>{{ $l['titulo'] }}</strong>
                                <small>{{ $l['descripcion'] }}</small>
                                <span class="logro-estado">✓ Conseguido</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if($bloqueados->isNotEmpty())
            <section class="logros-bloque" aria-labelledby="logros-ocultos">
                <h2 id="logros-ocultos">Por descubrir <span class="logros-contador">{{ $bloqueados->count() }}</span></h2>
                <ul class="logros-lista">
                    @foreach($bloqueados as $l)
                        <li class="logro logro-oculto">
                            <span class="logro-icono" aria-hidden="true">{{ $l['icono'] }}</span>
                            <span class="logro-texto">
                                <strong>Logro por descubrir</strong>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
