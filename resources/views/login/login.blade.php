<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="icon" href="{{ Storage::url('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte-login.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-login.css') }}">
</head>
<body class="mediahub-login-body">
    <main class="login-wrapper">
        <div class="register-box">
            <div class="register-logo">
                <b role="heading" aria-level="1">MEDIAHUB</b>
                <div class="arcade-subtitle">ACCESO AL SISTEMA</div>
            </div>
            <div class="card mediahub-card">
                <p class="mensaje-login">INICIAR SESIÓN</p>
                <form action="{{ route('iniciar_sesion') }}" method="POST">
                    @csrf
                    <div class="input-group">
                        <input type="email" name="email" class="form-control" placeholder="Email" value="{{ old('email') }}" required>
                    </div>
                    <div class="input-group">
                        <input type="password" name="password" class="form-control" placeholder="Contraseña" required>
                    </div>
                    @if ($restante > 0)
                        <div class="alert alert-danger" id="aviso-bloqueo" data-segundos="{{ $restante }}">
                            Demasiados intentos fallidos. Podrás volver a intentarlo en
                            <b><span id="cuenta-atras">{{ $restante }}</span> s</b>.
                        </div>
                    @elseif ($errors->has('login'))
                        <div class="alert alert-danger">
                            {{ $errors->first('login') }}
                        </div>
                    @endif
                    <div class="buttons-wrapper">
                        <a href="{{ route('registro') }}">Crear cuenta</a>
                        <button type="submit" class="btn btn-primary" id="boton-entrar" @disabled($restante > 0)>
                            ENTRAR
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    <script src="{{ asset('assets/js/pages/login/login.js') }}"></script>
</body>
</html>