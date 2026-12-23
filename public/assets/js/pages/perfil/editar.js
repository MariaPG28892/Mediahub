// Editar perfil: vista previa de la foto y contador de caracteres.
(function () {
    const inputFoto = document.getElementById('foto');
    const imagen = document.getElementById('editar-foto-img');
    const nombreArchivo = document.getElementById('editar-foto-nombre');

    if (inputFoto && imagen) {
        inputFoto.addEventListener('change', function () {
            const archivo = inputFoto.files && inputFoto.files[0];
            if (!archivo) { return; }
            imagen.src = URL.createObjectURL(archivo);
            if (nombreArchivo) { nombreArchivo.textContent = archivo.name; }
        });
    }

    document.querySelectorAll('[data-contador]').forEach(function (campo) {
        const salida = document.getElementById(campo.dataset.contador);
        if (!salida) { return; }
        const max = campo.getAttribute('maxlength');
        const pintar = function () { salida.textContent = campo.value.length + (max ? ' / ' + max : ''); };
        campo.addEventListener('input', pintar);
        pintar();
    });
})();
