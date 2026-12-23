@extends('layouts.app')

@section('title', 'Editar perfil')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    <div class="perfil-editar-container">
        <a href="{{ route('perfil_usuario') }}" class="btn-editar" style="margin-bottom:15px;">
            Volver al perfil
        </a>
        <h2>Editar perfil</h2>
        {{--FOTO--}}
        <div class="foto-perfil">
            <img alt="Foto de perfil de {{ $usuario->name }}" src="{{ $usuario->foto ? Storage::url($usuario->foto) : Storage::url('default.png') }}">
        </div>

        {{-- FORMULARIO PARA ACTUALIZAR EL PERFIL --}}
        <form action="{{ route('actualizar_perfil') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <label for="foto">Cambiar foto</label>
            <input type="file" id="foto" name="foto">

            <label for="name">Nombre</label>
            <input type="text" id="name" name="name" value="{{ old('name', $usuario->name) }}">

            <label for="fecha_nacimiento">Fecha de nacimiento</label>
            <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" value="{{ old('fecha_nacimiento', $usuario->fecha_nacimiento) }}">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $usuario->email) }}">

            <label for="telefono">Teléfono</label>
            <input type="text" id="telefono" name="telefono" value="{{ old('telefono', $usuario->telefono) }}">

            <label for="biografia">Biografía</label>
            <textarea id="biografia" name="biografia">{{ old('biografia', $usuario->biografia) }}</textarea>

            <button type="submit">
                Guardar cambios
            </button>
        </form>
    </div>
@endsection