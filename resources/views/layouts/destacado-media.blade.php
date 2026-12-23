{{--
    Banner con el primer título del catálogo.
    Variables: $href, $img, $titulo, $etiqueta, $nota (opcional), $anio (opcional), $texto (opcional)
--}}
<section class="destacado-media" aria-labelledby="destacado-titulo">
    <img class="destacado-fondo" src="{{ $img }}" alt="" fetchpriority="high">
    <div class="destacado-contenido">
        <span class="destacado-etiqueta">{{ $etiqueta }}</span>
        <h2 id="destacado-titulo" class="destacado-titulo">{{ $titulo }}</h2>
        <p class="destacado-meta">
            @if(($nota ?? 0) > 0)
                <span class="destacado-nota">★ {{ number_format($nota, 1) }}</span>
            @endif
            @if(!empty($anio))
                <span>{{ $anio }}</span>
            @endif
        </p>
        @if(!empty($texto))
            <p class="destacado-texto">{{ $texto }}</p>
        @endif
        <a href="{{ $href }}" class="destacado-boton">Ver detalles</a>
    </div>
</section>
