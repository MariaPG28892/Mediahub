// Función para seleccionar el género de series desde js, para poder hacerlo más fácil cambiando la ruta.
// Conserva el orden elegido (?orden=) al cambiar de género.
function enviarGenero() {
    const genero = document.getElementById('selectGenero').value;
    const selectorOrden = document.getElementById('selectOrden');
    const orden = selectorOrden ? selectorOrden.value : 'popularidad';

    const ruta = genero ? "/series/genero/" + genero : "/series";
    window.location.href = ruta + (orden !== 'popularidad' ? "?orden=" + orden : "");
    return false;
}
