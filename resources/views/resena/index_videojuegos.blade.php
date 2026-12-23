@extends('layouts.app')

@section('title', 'Mis reseñas')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-secciones.css') }}">
@endsection

@section('content')
    <div class="perfil-container">
        <div class="cabecera-seccion">
            <h2 class="mis-resenas-titulo">Mis reseñas de videojuegos</h2>
            <a href="{{ route('perfil_usuario') }}" class="btn-editar">Volver al perfil</a>
        </div>

        <div class="mis-resenas-lista">
            @forelse($resenas as $resena)
                @include('layouts.mi-resena', [
                    'resena' => $resena,
                    'titulo' => $resena->videojuego?->nombre ?? 'Videojuego eliminado',
                    'poster' => $resena->videojuego?->poster,
                    'ficha' => $resena->videojuego ? route('ver_detalle_videojuego', $resena->videojuego->rawg_id) : null,
                    'eliminarRoute' => 'eliminar_resena_videojuego',
                ])
            @empty
                <p class="resenas-vacio">Todavía no has escrito reseñas de videojuegos. Entra en la ficha de cualquiera y cuéntanos qué te ha parecido.</p>
            @endforelse
        </div>
    </div>
    <script src="{{ asset('assets/js/pages/detalle/resenas.js') }}" defer></script>
@endsection
