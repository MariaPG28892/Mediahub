@extends('layouts.app')

@section('title', 'Editar perfil')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('content')
    <div class="perfil-editar-container">
        <a href="{{ route('perfil_usuario') }}" class="btn-editar editar-volver">
            ← Volver al perfil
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

            <div class="campo campo-ancho">
                <label for="foto">Cambiar foto</label>
                <input type="file" id="foto" name="foto" accept="image/*">
            </div>

            <div class="campo">
                <label for="name">Nombre</label>
                <input type="text" id="name" name="name" value="{{ old('name', $usuario->name) }}">
            </div>

            <div class="campo">
                <label for="fecha_nacimiento">Fecha de nacimiento</label>
                <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" value="{{ old('fecha_nacimiento', $usuario->fecha_nacimiento?->format('Y-m-d')) }}">
            </div>

            <div class="campo">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $usuario->email) }}">
            </div>

            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input type="text" id="telefono" name="telefono" value="{{ old('telefono', $usuario->telefono) }}">
            </div>

            <div class="campo campo-ancho">
                <label for="biografia">Biografía</label>
                <textarea id="biografia" name="biografia">{{ old('biografia', $usuario->biografia) }}</textarea>
            </div>

            <button type="submit" class="editar-guardar">
                Guardar cambios
            </button>
        </form>
    </div>
@endsection
