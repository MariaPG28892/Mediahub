// Avisos del sitio (layouts/mensajes.blade.php):
// - los de éxito e información se cierran solos a los 8 s (se pausa si el ratón o el foco están encima)
// - los errores se quedan hasta que el usuario los cierra
// - todos tienen botón de cerrar y se cierran con la tecla Escape
document.addEventListener('DOMContentLoaded', function () {
    var TIEMPO = 8000;
    var contenedor = document.querySelector('.alert-neon-contenedor');
    if (!contenedor) return;

    function cerrar(aviso) {
        if (!aviso.parentNode) return;
        aviso.classList.add('saliendo');
        setTimeout(function () {
            aviso.remove();
            if (!contenedor.children.length) contenedor.remove();
        }, 400);
    }

    contenedor.querySelectorAll('.alert-neon').forEach(function (aviso) {
        var boton = aviso.querySelector('.alert-neon-cerrar');
        if (boton) boton.addEventListener('click', function () { cerrar(aviso); });

        if (aviso.classList.contains('error')) return;

        var temporizador;
        function programar() {
            clearTimeout(temporizador);
            temporizador = setTimeout(function () { cerrar(aviso); }, TIEMPO);
        }
        function pausar() { clearTimeout(temporizador); }

        aviso.addEventListener('mouseenter', pausar);
        aviso.addEventListener('focusin', pausar);
        aviso.addEventListener('mouseleave', programar);
        aviso.addEventListener('focusout', programar);
        programar();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            contenedor.querySelectorAll('.alert-neon').forEach(cerrar);
        }
    });
});
