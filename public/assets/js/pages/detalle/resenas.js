// Reseñas de las fichas: contador de caracteres y confirmación antes de borrar.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('textarea[data-contador]').forEach(function (area) {
        const salida = document.getElementById(area.dataset.contador);
        if (!salida) return;
        const actualizar = function () {
            salida.textContent = area.value.length + ' / ' + area.maxLength;
        };
        area.addEventListener('input', actualizar);
        actualizar();
    });

    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.dataset.confirmar)) e.preventDefault();
        });
    });
});
