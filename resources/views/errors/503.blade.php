@extends('layouts.app')

@section('title', 'Servicio no disponible')

@section('content')
    <div style="max-width: 560px; margin: 60px auto; text-align: center; color: white;">
        <h1 style="font-size: 3rem; margin-bottom: 10px;">503</h1>
        <h2 style="margin-bottom: 15px;">Servicio no disponible</h2>
        <p style="margin-bottom: 25px;">
            {{ $exception->getMessage() ?: 'Ahora mismo no podemos completar la petición. Inténtalo de nuevo en unos minutos.' }}
        </p>
        <a href="javascript:location.reload()" class="boton-busqueda" style="text-decoration: none; margin-right: 10px;">Reintentar</a>
        <a href="{{ url('/inicio') }}" class="boton-busqueda" style="text-decoration: none;">Volver al inicio</a>
    </div>
@endsection
