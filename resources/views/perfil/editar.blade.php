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
                <label for="frase">Frase del perfil <span class="campo-ayuda">(máx. 100 caracteres)</span></label>
                <input type="text" id="frase" name="frase" maxlength="100" placeholder="Ej. Cinéfilo de domingo y jugador de noche" value="{{ old('frase', $usuario->frase) }}">
            </div>

            <div class="campo campo-ancho">
                <label for="biografia">Biografía</label>
                <textarea id="biografia" name="biografia">{{ old('biografia', $usuario->biografia) }}</textarea>
            </div>

            <button type="submit" class="editar-guardar">
                Guardar cambios
            </button>
        </form>

        {{-- CAMBIAR CONTRASEÑA --}}
        <h2 class="editar-subtitulo">Cambiar contraseña</h2>
        <form action="{{ route('cambiar_contrasena') }}" method="POST" autocomplete="off">
            @csrf
            @method('PUT')

            <div class="campo campo-ancho">
                <label for="password_actual">Contraseña actual</label>
                <input type="password" id="password_actual" name="password_actual" autocomplete="current-password" required>
            </div>

            <div class="campo">
                <label for="password">Nueva contraseña</label>
                <input type="password" id="password" name="password" minlength="6" autocomplete="new-password" required>
            </div>

            <div class="campo">
                <label for="password_confirmation">Repite la nueva contraseña</label>
                <input type="password" id="password_confirmation" name="password_confirmation" minlength="6" autocomplete="new-password" required>
            </div>

            <button type="submit" class="editar-guardar">
                Cambiar contraseña
            </button>
        </form>
    </div>
@endsection
