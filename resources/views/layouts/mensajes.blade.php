@php
    $avisos = [];
    foreach (['success' => 'success', 'error' => 'error', 'mensaje' => 'info'] as $clave => $clase) {
        if (session($clave)) {
            $avisos[] = ['clase' => $clase, 'texto' => session($clave)];
        }
    }
@endphp

@if (count($avisos) || $errors->any())
    <div class="alert-neon-contenedor">
        @foreach ($avisos as $aviso)
            {{-- Los errores usan role="alert" (se leen al instante); el resto role="status" --}}
            <div class="alert-neon {{ $aviso['clase'] }}" role="{{ $aviso['clase'] === 'error' ? 'alert' : 'status' }}">
                <span>{{ $aviso['texto'] }}</span>
                <button type="button" class="alert-neon-cerrar" aria-label="Cerrar aviso">&times;</button>
            </div>
        @endforeach

        @if ($errors->any())
            <div class="alert-neon error" role="alert">
                <ul style="margin:0; padding-left:15px; text-align:left;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="alert-neon-cerrar" aria-label="Cerrar aviso">&times;</button>
            </div>
        @endif
    </div>
    <script src="{{ asset('assets/js/layouts/mensajes.js') }}" defer></script>
@endif
