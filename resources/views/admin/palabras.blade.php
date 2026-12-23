@extends('layouts.app')

@section('title', 'Palabras prohibidas')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    <div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm">
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Palabras prohibidas</h2>
                <p class="adm-sub">{{ $palabras->count() }} {{ $palabras->count() === 1 ? 'palabra' : 'palabras' }} · se rechazan las reseñas que las contengan</p>
            </div>
            <a href="{{ route('admin_index') }}" class="gestor-atras">Volver al panel</a>
        </header>

        <section class="adm-panel adm-palabras-nueva" aria-labelledby="titulo-nueva-palabra">
            <h3 id="titulo-nueva-palabra" class="cabecera-seccion">Añadir una palabra</h3>
            <form method="POST" action="{{ route('admin_palabras_guardar') }}" class="adm-palabras-form">
                @csrf
                <label for="palabra" class="visualmente-oculto">Palabra o expresión</label>
                <input type="text" id="palabra" name="palabra" value="{{ old('palabra') }}" maxlength="60" placeholder="Palabra o expresión" autocomplete="off" required aria-describedby="ayuda-palabra">
                <button type="submit" class="gestor-btn gestor-btn-azul"><i class="fas fa-plus" aria-hidden="true"></i> Añadir</button>
            </form>
            @error('palabra')<p class="adm-error" role="alert">{{ $message }}</p>@enderror
            <p id="ayuda-palabra" class="adm-nota">No distingue mayúsculas ni tildes y solo salta con la palabra completa: «caca» bloquea «Caca!», pero no «cacatúa».</p>
        </section>

        <section class="adm-panel" aria-labelledby="titulo-lista-palabras">
            <h3 id="titulo-lista-palabras" class="cabecera-seccion">Lista actual</h3>
            @if($palabras->count())
                <ul class="adm-palabras">
                    @foreach($palabras as $p)
                        <li>
                            <span>{{ $p->palabra }}</span>
                            <form method="POST" action="{{ route('admin_palabras_eliminar', $p->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Quitar «{{ $p->palabra }}» de la lista"><i class="fas fa-times" aria-hidden="true"></i></button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="adm-vacio"><i class="fas fa-comment-slash" aria-hidden="true"></i> Todavía no hay palabras prohibidas.</p>
            @endif
        </section>
    </div>
    </div>
@endsection
