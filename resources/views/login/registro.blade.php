<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Crear cuenta · MediaHub</title>
    <link rel="icon" href="{{ Storage::url('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte-login.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-login.css') }}">
</head>
<body class="mediahub-login-body login-body-split">
    <main class="login-split">
        {{-- PANEL DE MARCA --}}
        <section class="login-marca" aria-labelledby="login-marca-titulo">
            <p class="login-marca-eyebrow">Únete en un minuto</p>
            <h1 id="login-marca-titulo" class="login-marca-titulo">MEDIAHUB</h1>
            <p class="login-marca-lema">Crea tu cuenta para guardar tus pendientes, puntuar lo que ves y recibir recomendaciones hechas a tu medida.</p>
            <ul class="login-marca-chips">
                <li class="chip-cian">Listas personales</li>
                <li class="chip-magenta">Puntuaciones</li>
                <li class="chip-verde">Recomendaciones</li>
            </ul>
        </section>

        {{-- FORMULARIO --}}
        <section class="login-panel">
            <div class="mediahub-card login-card registro-card">
                <h2 class="login-card-titulo">Crear cuenta</h2>
                <p class="login-card-sub">Rellena tus datos para empezar.</p>
                <form action="{{ route('validar_registro') }}" method="POST" class="registro-form">
                    @csrf
                    {{-- NOMBRE --}}
                    <div class="login-campo">
                        <label for="name">Nombre completo</label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="Nombre completo" autocomplete="name" value="{{ old('name') }}" required>
                        @error('name')
                            <div class="alert alert-danger" role="alert">{{ $message }}</div>
                        @enderror
                    </div>
                    {{-- USUARIO --}}
                    <div class="login-campo">
                        <label for="nombre_usuario">Nombre de usuario</label>
                        <input type="text" id="nombre_usuario" name="nombre_usuario" class="form-control" placeholder="Nombre de usuario" autocomplete="username" value="{{ old('nombre_usuario') }}" required>
                        @error('nombre_usuario')
                            <div class="alert alert-danger" role="alert">{{ $message }}</div>
                        @enderror
                    </div>
                    {{-- FECHA --}}
                    <div class="login-campo">
                        <label for="fecha_nacimiento">Fecha de nacimiento</label>
                        <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="form-control" autocomplete="bday" value="{{ old('fecha_nacimiento') }}" required>
                        @error('fecha_nacimiento')
                            <div class="alert alert-danger" role="alert">{{ $message }}</div>
                        @enderror
                    </div>
                    {{-- EMAIL --}}
                    <div class="login-campo">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="tu@email.com" autocomplete="email" value="{{ old('email') }}" required>
                        @error('email')
                            <div class="alert alert-danger" role="alert">{{ $message }}</div>
                        @enderror
                    </div>
                    {{-- PASSWORD --}}
                    <div class="login-campo">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Mínimo 6 caracteres" autocomplete="new-password" aria-describedby="ayuda-password" required>
                        <small id="ayuda-password" class="login-ayuda">Mínimo 6 caracteres.</small>
                        @error('password')
                            <div class="alert alert-danger" role="alert">{{ $message }}</div>
                        @enderror
                    </div>
                    {{-- CONFIRMAR --}}
                    <div class="login-campo">
                        <label for="password_confirmation">Confirmar contraseña</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Repite la contraseña" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary login-entrar registro-enviar">
                        CREAR CUENTA
                    </button>
                </form>
                <p class="login-registro">¿Ya tienes cuenta? <a href="{{ route('login') }}">Volver al login</a></p>
            </div>
        </section>
    </main>
</body>
</html>
