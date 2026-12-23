{{--
    Sección de reseñas de una ficha.
    Parámetros: $resenas, $miResena, $resumenResenas, $guardarRoute, $campo (pelicula_id...), $itemId,
                $actualizarRoute, $eliminarRoute, $tipoTexto (película, serie, juego)
--}}
<section class="reseñas-seccion resenas-detalle" aria-labelledby="resenas-titulo" id="resenas">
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

    @php
        $tipoVoto = $tipoTexto === 'película' ? 'pelicula' : ($tipoTexto === 'serie' ? 'serie' : 'videojuego');
    @endphp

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
            <label class="resena-spoiler-check">
                <input type="checkbox" name="spoiler" value="1" @checked(old('spoiler'))>
                Contiene spoilers
            </label>
            <div class="resena-pie-form">
                <span class="resena-contador" id="contador-nueva" aria-live="polite"></span>
                <button type="submit" class="reseña-btn">
                    <i class="fas fa-paper-plane" aria-hidden="true"></i> Publicar
                </button>
            </div>
            <p class="resena-aviso">Un gestor revisará tu reseña antes de que se publique.</p>
        </form>
    @endif

    {{-- Orden de la lista (enlaces normales: funciona sin JS) --}}
    @if($resenas->count() > 1 || $listaResenas['restantes'] > 0 || $listaResenas['orden'] !== 'recientes')
        <nav class="resenas-orden" aria-label="Ordenar reseñas">
            <span>Ordenar por:</span>
            @foreach(\App\Services\ResenasFicha::ORDENES as $clave => $texto)
                <a href="{{ request()->fullUrlWithQuery(['orden' => $clave === 'recientes' ? null : $clave, 'mostrar' => null]) }}#resenas-lista"
                   class="{{ $listaResenas['orden'] === $clave ? 'activo' : '' }}"
                   @if($listaResenas['orden'] === $clave) aria-current="true" @endif>{{ $texto }}</a>
            @endforeach
        </nav>
    @endif

    <div class="resenas-lista-nueva" id="resenas-lista">
        @forelse($resenas as $resena)
            @include('layouts.resena-tarjeta', ['resena' => $resena, 'propia' => false, 'tipoVoto' => $tipoVoto])
        @empty
            @unless($miResena)
                <p class="resenas-vacio">Todavía no hay reseñas de {{ $tipoTexto === 'película' ? 'esta película' : ($tipoTexto === 'serie' ? 'esta serie' : 'este juego') }}. ¡Sé la primera persona en escribir una!</p>
            @endunless
        @endforelse
    </div>

    @if($listaResenas['restantes'] > 0)
        <div class="resenas-mas">
            <a class="resenas-mas-boton" href="{{ request()->fullUrlWithQuery(['mostrar' => $listaResenas['siguiente']]) }}#resenas-lista">
                Ver más reseñas ({{ $listaResenas['restantes'] }} más)
            </a>
        </div>
    @endif
</section>
<script src="{{ asset('assets/js/pages/detalle/resenas.js') }}" defer></script>
