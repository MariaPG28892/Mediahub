// Menú lateral del panel: en pantallas estrechas se pliega tras un botón.
// Sin JavaScript el menú se queda siempre visible.
(function () {
    const menu = document.getElementById('adm-menu');
    const boton = document.getElementById('adm-menu-toggle');
    if (!menu || !boton) return;

    menu.classList.add('adm-menu-colapsable');
    boton.hidden = false;

    boton.addEventListener('click', function () {
        const abierto = menu.classList.toggle('abierto');
        boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && menu.classList.contains('abierto')) {
            menu.classList.remove('abierto');
            boton.setAttribute('aria-expanded', 'false');
            boton.focus();
        }
    });
})();
