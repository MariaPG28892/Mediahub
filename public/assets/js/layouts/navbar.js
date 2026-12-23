// Menú hamburguesa del navbar (móvil): abre/cierra y mantiene aria-expanded.
(function () {
    var boton = document.getElementById('menu-toggle');
    var menu = document.getElementById('navbar-menu');
    if (!boton || !menu) return;

    function cambiar(abrir) {
        menu.classList.toggle('active', abrir);
        boton.setAttribute('aria-expanded', abrir ? 'true' : 'false');
        var icono = boton.querySelector('i');
        if (icono) {
            icono.classList.toggle('fa-bars', !abrir);
            icono.classList.toggle('fa-times', abrir);
        }
    }

    boton.addEventListener('click', function () {
        cambiar(!menu.classList.contains('active'));
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && menu.classList.contains('active')) {
            cambiar(false);
            boton.focus();
        }
    });
})();
