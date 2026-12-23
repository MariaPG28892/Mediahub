<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · MediaHub</title>
    <link rel="icon" href="{{ Storage::url('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte-login.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-login.css') }}">
</head>
<body class="mediahub-login-body login-body-split">
    <main class="login-split">
        {{-- PANEL DE MARCA --}}
        <section class="login-marca" aria-labelledby="login-marca-titulo">
            <p class="login-marca-eyebrow">Tu biblioteca de entretenimiento</p>
            <h1 id="login-marca-titulo" class="login-marca-titulo">MEDIAHUB</h1>
            <p class="login-marca-lema">Películas, series y videojuegos en un solo sitio: guarda lo que quieres ver, puntúa lo que has visto y descubre qué viene después.</p>
            <ul class="login-marca-chips">
                <li class="chip-cian">Películas</li>
                <li class="chip-magenta">Series</li>
                <li class="chip-verde">Videojuegos</li>
            </ul>
        </section>

        {{-- FORMULARIO --}}
        <section class="login-panel">
            <div class="mediahub-card login-card">
                <h2 class="login-card-titulo">Iniciar sesión</h2>
                <p class="login-card-sub">Entra para ver tus listas y recomendaciones.</p>
                <form action="{{ route('iniciar_sesion') }}" method="POST">
                    @csrf
                    <div class="login-campo">
                        <label for="login-email">Email</label>
                        <input type="email" id="login-email" name="email" class="form-control" placeholder="tu@email.com" autocomplete="email" value="{{ old('email') }}" required>
                    </div>
                    <div class="login-campo">
                        <label for="login-password">Contraseña</label>
                        <div class="login-password">
                            <input type="password" id="login-password" name="password" class="form-control" placeholder="Tu contraseña" autocomplete="current-password" required>
                            <button type="button" class="login-ver" id="ver-password" aria-controls="login-password" aria-pressed="false">Mostrar</button>
                        </div>
                    </div>
                    @if ($restante > 0)
                        <div class="alert alert-danger" id="aviso-bloqueo" role="alert" data-segundos="{{ $restante }}">
                            Demasiados intentos fallidos. Podrás volver a intentarlo en
                            <b><span id="cuenta-atras">{{ $restante }}</span> s</b>.
                        </div>
                    @elseif ($errors->has('login'))
                        <div class="alert alert-danger" role="alert">
                            {{ $errors->first('login') }}
                        </div>
                    @endif
                    <button type="submit" class="btn btn-primary login-entrar" id="boton-entrar" @disabled($restante > 0)>
                        ENTRAR
                    </button>
                </form>
                <p class="login-registro">¿Aún no tienes cuenta? <a href="{{ route('registro') }}">Crear cuenta</a></p>
            </div>
        </section>
    </main>
    <script src="{{ asset('assets/js/pages/login/login.js') }}"></script>
</body>
</html>
