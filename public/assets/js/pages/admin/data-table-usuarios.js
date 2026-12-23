// Tabla de usuarios del admin (DataTables) con exportación a Excel y PDF.
$(document).ready(function () {
    const tabla = $('#tablaUsuarios').DataTable({
        responsive: true,
        pageLength: 20,

        language: {
            processing: "Procesando...",
            search: "Buscar:",
            lengthMenu: "Mostrar _MENU_ registros",
            info: "Mostrando _START_ a _END_ de _TOTAL_ usuarios",
            infoEmpty: "No hay usuarios disponibles",
            infoFiltered: "(filtrado de _MAX_ usuarios totales)",
            loadingRecords: "Cargando...",
            zeroRecords: "No se encontraron resultados",
            emptyTable: "No hay datos en la tabla",
            paginate: {
                first: "Primero",
                previous: "Anterior",
                next: "Siguiente",
                last: "Último"
            }
        },

        dom: '<"barra-gestor"B>rtip',

        buttons: [
            {
                extend: 'excelHtml5',
                text: 'Descargar EXCEL',
                className: 'boton-csv-gestor',
                title: 'usuarios_sistema'
            },
            {
                extend: 'pdfHtml5',
                text: 'Descargar PDF',
                className: 'boton-csv-gestor',
                title: 'usuarios_sistema',
                orientation: 'landscape', 
                pageSize: 'A4'
            }
        ]
    });

    // El buscador filtra la tabla al escribir (nombre, usuario, email, rol, estado...).
    $('#buscadorTabla').on('input', function () {
        tabla.search(this.value).draw();
    });
});
