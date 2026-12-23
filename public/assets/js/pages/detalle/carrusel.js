// Carruseles de las fichas de detalle: las flechas solo aparecen si hay más tarjetas de las que caben
// y se ocultan al llegar al principio o al final.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-carrusel]').forEach(function (carrusel) {
        const fila = carrusel.querySelector('[data-carrusel-fila]');
        const flechas = carrusel.querySelectorAll('[data-carrusel-flecha]');
        const anterior = carrusel.querySelector('[data-carrusel-flecha="-1"]');
        const siguiente = carrusel.querySelector('[data-carrusel-flecha="1"]');
        if (!fila || !anterior || !siguiente) return;

        function actualizar() {
            const maximo = fila.scrollWidth - fila.clientWidth;
            anterior.hidden = maximo <= 1 || fila.scrollLeft <= 1;
            siguiente.hidden = maximo <= 1 || fila.scrollLeft >= maximo - 1;
        }

        flechas.forEach(function (flecha) {
            flecha.addEventListener('click', function () {
                const tarjeta = fila.querySelector('li');
                const paso = tarjeta ? tarjeta.offsetWidth + 16 : 200;
                const sinMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                fila.scrollBy({ left: paso * 3 * Number(flecha.dataset.carruselFlecha), behavior: sinMovimiento ? 'auto' : 'smooth' });
            });
        });

        fila.addEventListener('scroll', actualizar, { passive: true });
        window.addEventListener('resize', actualizar);
        window.addEventListener('load', actualizar);
        actualizar();
    });
});
