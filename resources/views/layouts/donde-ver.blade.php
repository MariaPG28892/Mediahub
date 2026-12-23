{{--
    Dónde ver un título en España. Parámetro: $proveedores (de TmdbService::proveedores) o null.
    Los datos son de JustWatch: TMDB pide mencionarlo.
--}}
@if(!empty($proveedores))
    @php
        $grupos = ['incluido' => 'Incluido en tu suscripción', 'alquiler' => 'Alquiler', 'compra' => 'Compra'];
    @endphp
    <section class="donde-ver" aria-labelledby="donde-ver-titulo">
        <p class="detalle-media-label" id="donde-ver-titulo">Dónde verla</p>
        @foreach($grupos as $clave => $etiqueta)
            @if(!empty($proveedores[$clave]))
                <div class="donde-ver-grupo">
                    <p class="donde-ver-etiqueta">{{ $etiqueta }}</p>
                    <ul class="donde-ver-lista">
                        @foreach($proveedores[$clave] as $p)
                            <li>
                                <img src="https://image.tmdb.org/t/p/w92{{ $p['logo'] }}" alt="{{ $p['nombre'] }}" title="{{ $p['nombre'] }}" width="46" height="46" loading="lazy">
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
        <p class="donde-ver-fuente">
            Disponibilidad en España según JustWatch.
            @if(!empty($proveedores['enlace']))
                <a href="{{ $proveedores['enlace'] }}" target="_blank" rel="noopener noreferrer">Ver todas las opciones<span class="sr-only"> (se abre en una pestaña nueva)</span></a>
            @endif
        </p>
    </section>
@endif
