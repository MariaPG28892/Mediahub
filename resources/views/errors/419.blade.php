@extends('errors.plantilla')

@section('codigo', '419')
@section('titulo', 'La sesión ha caducado')
@section('mensaje', 'Vuelve a cargar la página e inténtalo de nuevo.')

@section('acciones')
<a href="javascript:location.reload()" class="error-boton">Recargar</a>
@endsection
