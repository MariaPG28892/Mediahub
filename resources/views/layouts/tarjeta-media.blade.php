{{--
    Tarjeta de un catálogo (película, serie o videojuego).
    Variables: $href, $img, $titulo, $nota (opcional), $anio (opcional), $texto (opcional: sinopsis o géneros), $juego (opcional: imagen 4:3)
--}}
<a href="{{ $href }}" class="card-media-link">
    <div class="card-media">
        <div class="poster-media">
            <img @class(['img-videojuego' => !empty($juego)]) loading="lazy" src="{{ $img }}" alt="">
            @if(($nota ?? 0) > 0)
                <span class="nota-media" title="Valoración media">★ {{ number_format($nota, 1) }}</span>
            @endif
            @if(!empty($anio) || !empty($texto))
                <div class="info-media" aria-hidden="true">
                    @if(!empty($anio))
                        <span class="info-anio">{{ $anio }}</span>
                    @endif
                    @if(!empty($texto))
                        <p class="info-texto">{{ $texto }}</p>
                    @endif
                </div>
            @endif
        </div>
        <div class="titulo-media">
            {{ $titulo }}
        </div>
    </div>
</a>
