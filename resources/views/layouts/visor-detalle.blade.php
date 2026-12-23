{{-- Diálogo para ver el tráiler o una captura ampliada. Lo controla public/assets/js/pages/detalle/visor.js --}}
<dialog id="visor-detalle" class="visor-detalle" aria-label="Visor">
    <button type="button" class="visor-cerrar" id="visor-cerrar" aria-label="Cerrar">
        <i class="fas fa-times" aria-hidden="true"></i>
    </button>
    <div id="visor-contenido" class="visor-contenido"></div>
</dialog>
<script src="{{ asset('assets/js/pages/detalle/visor.js') }}" defer></script>
