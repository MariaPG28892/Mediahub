@extends('errors.plantilla')

@section('codigo', '503')
@section('titulo', 'Servicio no disponible')
@section('mensaje', $exception->getMessage() ?: 'Ahora mismo no podemos completar la petición. Inténtalo de nuevo en unos minutos.')

@section('acciones')
<a href="javascript:location.reload()" class="error-boton">Reintentar</a>
@endsection
