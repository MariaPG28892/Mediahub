@extends('layouts.app')

@section('title', 'Mis avisos')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    <div class="perfil-container avisos-pagina">
        <header class="avisos-cabecera">
            <div>
                <h2 class="avisos-titulo">Mis avisos</h2>
                <p class="avisos-sub">Lo que el equipo de moderación ha hecho con tus reseñas y tu cuenta.</p>
            </div>
            @if($avisos->total() > 0)
                <form method="POST" action="{{ route('avisos_vaciar') }}" onsubmit="return confirm('¿Eliminar todos tus avisos?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="avisos-vaciar"><i class="fas fa-trash-alt" aria-hidden="true"></i> Vaciar avisos</button>
                </form>
            @endif
        </header>

        @if($avisos->isEmpty())
            <p class="avisos-vacio"><i class="fas fa-bell-slash" aria-hidden="true"></i> No tienes avisos. Cuando moderemos algo tuyo, lo verás aquí.</p>
        @else
            <ul class="avisos-lista">
                @foreach($avisos as $a)
                    @php($d = $a->data)
                    <li class="aviso aviso-{{ $d['tono'] ?? 'info' }} {{ in_array($a->id, $nuevos, true) ? 'aviso-nuevo' : '' }}">
                        <span class="aviso-icono" aria-hidden="true"><i class="{{ $d['icono'] ?? 'fas fa-bell' }}"></i></span>
                        <div class="aviso-cuerpo">
                            <p class="aviso-titulo">
                                {{ $d['titulo'] ?? 'Aviso' }}
                                @if(in_array($a->id, $nuevos, true))<span class="aviso-chip">Nuevo</span>@endif
                            </p>
                            <p class="aviso-texto">{{ $d['texto'] ?? '' }}</p>
                            @if(!empty($d['url']))<a href="{{ $d['url'] }}" class="aviso-enlace">Verlo ›</a>@endif
                        </div>
                        <time class="aviso-cuando" datetime="{{ $a->created_at->toIso8601String() }}">{{ $a->created_at->locale('es')->diffForHumans() }}</time>
                    </li>
                @endforeach
            </ul>
            <div class="avisos-paginacion">{{ $avisos->links() }}</div>
        @endif
    </div>
@endsection
