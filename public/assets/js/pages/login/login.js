// Cuenta atrás del bloqueo de login por exceso de intentos.
// Los segundos que quedan los pone el servidor en el atributo data-segundos del aviso.
document.addEventListener('DOMContentLoaded', function () {
    var aviso = document.getElementById('aviso-bloqueo');
    var cuenta = document.getElementById('cuenta-atras');
    var boton = document.getElementById('boton-entrar');

    if (!aviso || !cuenta || !boton) {
        return;
    }

    var fin = Date.now() + parseInt(aviso.dataset.segundos, 10) * 1000;

    var temporizador = setInterval(function () {
        var segundos = Math.ceil((fin - Date.now()) / 1000);

        if (segundos <= 0) {
            clearInterval(temporizador);
            aviso.className = 'alert alert-success';
            aviso.textContent = 'Ya puedes volver a intentarlo.';
            boton.disabled = false;
            return;
        }

        cuenta.textContent = segundos;
    }, 250);
});

// Botón "Mostrar / Ocultar" de la contraseña.
document.addEventListener('DOMContentLoaded', function () {
    var boton = document.getElementById('ver-password');
    var campo = document.getElementById('login-password');

    if (!boton || !campo) {
        return;
    }

    boton.addEventListener('click', function () {
        var visible = campo.type === 'text';
        campo.type = visible ? 'password' : 'text';
        boton.textContent = visible ? 'Mostrar' : 'Ocultar';
        boton.setAttribute('aria-pressed', visible ? 'false' : 'true');
    });
});
