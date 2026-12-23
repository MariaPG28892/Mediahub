{{--
    Una reseña propia en "Mis reseñas".
    Parámetros: $resena, $titulo, $poster, $ficha (url de la ficha o null si el contenido ya no existe), $eliminarRoute
--}}
<article class="mi-resena {{ $resena->aprobada ? 'mi-resena-publicada' : 'mi-resena-pendiente' }}">
    <img class="mi-resena-poster" alt="" loading="lazy" src="{{ $poster ?: asset('images/no-poster.png') }}">
    <div class="mi-resena-cuerpo">
        <header class="mi-resena-cabecera">
            <h3 class="mi-resena-titulo">
                @if($ficha)
                    <a href="{{ $ficha }}#resenas">{{ $titulo }}</a>
                @else
                    {{ $titulo }}
                @endif
            </h3>
            <time class="mi-resena-fecha" datetime="{{ $resena->created_at->toDateString() }}" title="{{ $resena->created_at->format('d/m/Y H:i') }}">
                {{ $resena->created_at->locale('es')->diffForHumans() }}
            </time>
        </header>

        <p class="mi-resena-etiquetas">
            <span class="resena-estado {{ $resena->aprobada ? 'estado-publicada' : 'estado-pendiente' }}">
                {{ $resena->aprobada ? 'Publicada' : 'Pendiente de aprobación' }}
            </span>
            @if($resena->spoiler)
                <span class="resena-estado estado-spoiler">Spoilers</span>
            @endif
        </p>

        <p class="mi-resena-texto">{{ $resena->contenido }}</p>

        <div class="resena-acciones">
            @if($ficha)
                <a class="mi-resena-enlace" href="{{ $ficha }}#resenas"><i class="fas fa-pen" aria-hidden="true"></i> Ver y editar en la ficha</a>
            @endif
            <form method="POST" action="{{ route($eliminarRoute, $resena->id) }}" data-confirmar="¿Seguro que quieres borrar esta reseña?">
                @csrf
                @method('DELETE')
                <button type="submit" class="resena-borrar"><i class="fas fa-trash" aria-hidden="true"></i> Borrar</button>
            </form>
        </div>
    </div>
</article>
