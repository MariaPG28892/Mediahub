{{--
    Carrusel de títulos recomendados (mismo estilo que los del perfil). Lo mueve public/assets/js/pages/detalle/carrusel.js
    Parámetros: $recomendadas (resultados de TMDB), $rutaDetalle, $campoTitulo ('title' | 'name'), $encabezado
--}}
@if(!empty($recomendadas))
    <section class="recomendadas" aria-labelledby="recomendadas-titulo">
        <h2 class="recomendadas-titulo" id="recomendadas-titulo">{{ $encabezado }}</h2>
        <div class="recomendadas-carrusel" data-carrusel>
            <button type="button" class="recomendadas-flecha izquierda" data-carrusel-flecha="-1" aria-label="Ver anteriores" hidden>
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
            </button>
            <ul class="recomendadas-fila" data-carrusel-fila>
                @foreach($recomendadas as $r)
                    <li>
                        <a class="recomendada" href="{{ route($rutaDetalle, $r['id']) }}">
                            <img src="https://image.tmdb.org/t/p/w342{{ $r['poster_path'] }}" alt="" loading="lazy">
                            <span class="recomendada-nombre">{{ $r[$campoTitulo] ?? '' }}</span>
                            @if(!empty($r['vote_average']))
                                <span class="recomendada-nota"><i class="fas fa-star" aria-hidden="true"></i> {{ number_format($r['vote_average'], 1) }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
            <button type="button" class="recomendadas-flecha derecha" data-carrusel-flecha="1" aria-label="Ver más" hidden>
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </button>
        </div>
    </section>
    <script src="{{ asset('assets/js/pages/detalle/carrusel.js') }}" defer></script>
@endif
