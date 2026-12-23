@extends('layouts.app')

@section('title', 'Editar perfil')

@section('styles')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
@endsection

@section('scripts')
    <script src="{{ asset('assets/js/pages/perfil/editar.js') }}" defer></script>
@endsection

@section('content')
    <div class="perfil-editar-container editar-v2">
        <a href="{{ route('perfil_usuario') }}" class="btn-editar editar-volver">← Volver al perfil</a>
        <h2>Editar perfil</h2>
        <p class="editar-intro">Cambia cómo te ven los demás y gestiona tu cuenta.</p>

        <div class="editar-columnas">
        {{-- PERFIL --}}
        <form action="{{ route('actualizar_perfil') }}" method="POST" enctype="multipart/form-data" class="editar-tarjeta">
            @csrf
            @method('PUT')

            <div class="editar-cabecera-foto campo-ancho">
                <div class="foto-perfil">
                    <img id="editar-foto-img" alt="Foto de perfil de {{ $usuario->name }}" src="{{ $usuario->foto ? Storage::url($usuario->foto) : Storage::url('default.png') }}">
                </div>
                <div class="editar-foto-accion">
                    <strong>Foto de perfil</strong>
                    <label for="foto" class="btn-subir">Elegir imagen</label>
                    <input type="file" id="foto" name="foto" accept="image/*" class="visualmente-oculto">
                    <span id="editar-foto-nombre" class="campo-ayuda">JPG o PNG, se mostrará en círculo.</span>
                </div>
            </div>

            <h3 class="editar-seccion campo-ancho">Datos personales</h3>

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

            <h3 class="editar-seccion campo-ancho">Sobre ti</h3>

            <div class="campo campo-ancho">
                <label for="frase">Frase del perfil <span class="campo-ayuda" id="contador-frase"></span></label>
                <input type="text" id="frase" name="frase" maxlength="100" data-contador="contador-frase" placeholder="Ej. Cinéfilo de domingo y jugador de noche" value="{{ old('frase', $usuario->frase) }}">
            </div>

            <div class="campo campo-ancho">
                <label for="biografia">Biografía</label>
                <textarea id="biografia" name="biografia">{{ old('biografia', $usuario->biografia) }}</textarea>
            </div>

            <div class="campo campo-ancho campo-privacidad">
                <input type="hidden" name="perfil_publico" value="0">
                <label class="privacidad-check" for="perfil_publico">
                    <input type="checkbox" id="perfil_publico" name="perfil_publico" value="1" @checked(old('perfil_publico', $usuario->perfil_publico))>
                    <span>Perfil público</span>
                </label>
                <p class="campo-ayuda">Si está activado, los demás usuarios pueden ver tus favoritos, reseñas publicadas y logros. Tu email y tus datos personales nunca se muestran.</p>
            </div>

            <button type="submit" class="editar-guardar">Guardar cambios</button>
        </form>

        <div class="editar-lado">
        {{-- SEGURIDAD --}}
        <form action="{{ route('cambiar_contrasena') }}" method="POST" autocomplete="off" class="editar-tarjeta">
            @csrf
            @method('PUT')

            <h3 class="editar-seccion campo-ancho">Cambiar contraseña</h3>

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

            <button type="submit" class="editar-guardar">Cambiar contraseña</button>
        </form>

        {{-- TU CUENTA --}}
        <section class="editar-tarjeta editar-tarjeta-cuenta" aria-labelledby="titulo-cuenta">
            <h3 class="editar-seccion" id="titulo-cuenta">Tu cuenta</h3>
            <div class="cuenta-bloque">
                <div class="cuenta-fila">
                    <div class="cuenta-texto">
                        <strong>Descargar mis datos</strong>
                        <span>Un archivo JSON con tu perfil, tus listas, reseñas y todo lo que has marcado.</span>
                    </div>
                    <a href="{{ route('exportar_datos') }}" class="btn-exportar">Descargar</a>
                </div>
                <div class="cuenta-fila cuenta-peligro">
                    <div class="cuenta-texto">
                        <strong>Eliminar cuenta</strong>
                        <span>Se borrarán tu perfil y todos tus datos. Esta acción no se puede deshacer.</span>
                    </div>
                    <form action="{{ route('perfil_eliminar') }}" method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar tu cuenta? Esta acción no se puede deshacer.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-borrar">Eliminar cuenta</button>
                    </form>
                </div>
            </div>
        </section>
        </div>
        </div>
    </div>
@endsection
