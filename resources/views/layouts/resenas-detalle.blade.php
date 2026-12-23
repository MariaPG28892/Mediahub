{{--
    Sección de reseñas de una ficha.
    Parámetros: $resenas, $miResena, $resumenResenas, $guardarRoute, $campo (pelicula_id...), $itemId,
                $actualizarRoute, $eliminarRoute, $tipoTexto (película, serie, juego)
--}}
<section class="reseñas-seccion resenas-detalle" aria-labelledby="resenas-titulo">
    <div class="resenas-encabezado">
        <h2 class="reseñas-title" id="resenas-titulo">Reseñas</h2>
        <ul class="resenas-resumen">
            <li><i class="fas fa-comments" aria-hidden="true"></i> {{ $resumenResenas['resenas'] }} {{ $resumenResenas['resenas'] === 1 ? 'reseña' : 'reseñas' }}</li>
            @if($resumenResenas['media'] !== null)
                <li>
                    <i class="fas fa-star" aria-hidden="true"></i>
                    Nota de la comunidad: <strong>{{ number_format($resumenResenas['media'], 1) }}/5</strong>
                    <span class="resumen-votos">({{ $resumenResenas['votos'] }} {{ $resumenResenas['votos'] === 1 ? 'voto' : 'votos' }})</span>
                </li>
            @endif
        </ul>
    </div>

    @if ($errors->any())
        <div class="resena-errores" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($miResena)
        @include('layouts.resena-tarjeta', ['resena' => $miResena, 'propia' => true, 'actualizarRoute' => $actualizarRoute, 'eliminarRoute' => $eliminarRoute])
    @else
        <form method="POST" action="{{ route($guardarRoute) }}" class="resena-formulario">
            @csrf
            <input type="hidden" name="{{ $campo }}" value="{{ $itemId }}">
            <label for="resena-contenido" class="resena-etiqueta">Cuéntanos qué te ha parecido {{ $tipoTexto === 'película' ? 'la película' : ($tipoTexto === 'serie' ? 'la serie' : 'el juego') }}</label>
            <textarea id="resena-contenido" name="contenido" class="reseña-input" rows="4" maxlength="1000" minlength="3" required placeholder="Escribe tu reseña..." data-contador="contador-nueva">{{ old('contenido') }}</textarea>
            <div class="resena-pie-form">
                <span class="resena-contador" id="contador-nueva" aria-live="polite"></span>
                <button type="submit" class="reseña-btn">
                    <i class="fas fa-paper-plane" aria-hidden="true"></i> Publicar
                </button>
            </div>
            <p class="resena-aviso">Un gestor revisará tu reseña antes de que se publique.</p>
        </form>
    @endif

    <div class="resenas-lista-nueva">
        @forelse($resenas as $resena)
            @include('layouts.resena-tarjeta', ['resena' => $resena, 'propia' => false])
        @empty
            @unless($miResena)
                <p class="resenas-vacio">Todavía no hay reseñas de {{ $tipoTexto === 'película' ? 'esta película' : ($tipoTexto === 'serie' ? 'esta serie' : 'este juego') }}. ¡Sé la primera persona en escribir una!</p>
            @endunless
        @endforelse
    </div>
</section>
<script src="{{ asset('assets/js/pages/detalle/resenas.js') }}" defer></script>
