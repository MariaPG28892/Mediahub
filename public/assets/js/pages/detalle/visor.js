// Visor de las fichas de detalle: tráiler de YouTube y capturas ampliadas.
// El vídeo no se pide a YouTube hasta que el usuario pulsa el botón.
document.addEventListener('DOMContentLoaded', function () {
    const visor = document.getElementById('visor-detalle');
    const contenido = document.getElementById('visor-contenido');
    if (!visor || !contenido) return;

    let abridor = null;

    function abrir(nodo, origen) {
        contenido.replaceChildren(nodo);
        abridor = origen;
        visor.showModal();
    }

    document.querySelectorAll('[data-trailer]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            const iframe = document.createElement('iframe');
            iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(boton.dataset.trailer) + '?autoplay=1&rel=0';
            iframe.title = 'Tráiler';
            iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
            iframe.allowFullscreen = true;
            abrir(iframe, boton);
        });
    });

    document.querySelectorAll('[data-imagen]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            const img = document.createElement('img');
            img.src = boton.dataset.imagen;
            img.alt = boton.dataset.alt || '';
            abrir(img, boton);
        });
    });

    document.getElementById('visor-cerrar').addEventListener('click', function () {
        visor.close();
    });

    // clic en el fondo oscuro
    visor.addEventListener('click', function (e) {
        if (e.target === visor) visor.close();
    });

    // al cerrar se vacía (para el vídeo) y el foco vuelve al botón que lo abrió
    visor.addEventListener('close', function () {
        contenido.replaceChildren();
        if (abridor) abridor.focus();
    });
});
