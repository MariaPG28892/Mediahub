// Moderación masiva de reseñas: seleccionar varias y aprobarlas o eliminarlas a la vez.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-moderacion]');
    if (!form) return;

    const todas = form.querySelector('[data-todas]');
    const filas = Array.from(form.querySelectorAll('[data-fila]'));
    const contador = form.querySelector('[data-contador]');
    const botones = Array.from(form.querySelectorAll('[data-masivo]'));
    const accion = form.querySelector('[data-accion]');

    const actualizar = () => {
        const marcadas = filas.filter((f) => f.checked).length;
        contador.textContent = marcadas;
        botones.forEach((b) => { b.disabled = marcadas === 0; });
        todas.checked = marcadas > 0 && marcadas === filas.length;
        todas.indeterminate = marcadas > 0 && marcadas < filas.length;
        filas.forEach((f) => f.closest('.adm-resena').classList.toggle('adm-resena-marcada', f.checked));
    };

    todas.addEventListener('change', () => {
        filas.forEach((f) => { f.checked = todas.checked; });
        actualizar();
    });
    filas.forEach((f) => f.addEventListener('change', actualizar));

    botones.forEach((b) => b.addEventListener('click', () => {
        const n = filas.filter((f) => f.checked).length;
        if (n === 0) return;
        const eliminar = b.dataset.masivo === 'eliminar';
        const texto = eliminar
            ? `¿Eliminar ${n} ${n === 1 ? 'reseña' : 'reseñas'}? Esta acción no se puede deshacer.`
            : `¿Aprobar ${n} ${n === 1 ? 'reseña' : 'reseñas'}?`;
        if (!confirm(texto)) return;
        accion.value = b.dataset.masivo;
        form.submit();
    }));

    actualizar();
});
