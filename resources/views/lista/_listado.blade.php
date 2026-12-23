{{--
    Pantalla común de "Mis listas" (películas, series y videojuegos).
    Recibe $cfg (textos y rutas del tipo de contenido), $items (paginados), $listas, $tipo y $conteos.
--}}
@php
    $estaEnLista = is_numeric($tipo);
    $listaActual = $estaEnLista ? $listas->firstWhere('id', (int) $tipo) : null;
    $pestanas = [];
    foreach ($cfg['estados'] as $clave => $etiqueta) {
        $pestanas[] = ['valor' => $clave, 'etiqueta' => $etiqueta, 'n' => $conteos[$cfg['conteo'][$clave]] ?? 0];
    }
    $tituloActual = $estaEnLista ? ($listaActual?->nombre ?? 'Lista') : ($cfg['titulos'][$tipo] ?? $cfg['titulos']['pendientes']);
@endphp

<div class="perfil-container">
    <div class="cabecera-seccion">
        <h2 class="lista-titulo">{{ $cfg['titulo'] }}</h2>
        <a href="{{ route('perfil_usuario') }}" class="btn-editar">Volver al perfil</a>
    </div>

    {{-- Pestañas: estados y listas propias --}}
    <nav class="lista-nav" aria-label="Secciones de {{ $cfg['titulo'] }}">
        <ul class="lista-tabs">
            @foreach($pestanas as $t)
                <li>
                    <a href="{{ request()->url() }}?tipo={{ $t['valor'] }}" class="lista-tab {{ $tipo === $t['valor'] ? 'activa' : '' }}" @if($tipo === $t['valor']) aria-current="page" @endif>
                        {{ $t['etiqueta'] }} <span class="pestana-n">{{ $t['n'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="lista-propias">
            <span class="lista-propias-titulo">Mis listas</span>
            <ul class="lista-tabs">
                @foreach($listas as $l)
                    <li>
                        <a href="{{ request()->url() }}?tipo={{ $l->id }}" class="lista-tab lista-tab-propia {{ $estaEnLista && (int) $tipo === $l->id ? 'activa' : '' }}" @if($estaEnLista && (int) $tipo === $l->id) aria-current="page" @endif>
                            {{ $l->nombre }} <span class="pestana-n">{{ $l->{$cfg['relacion'].'_count'} ?? 0 }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <details class="lista-nueva">
                <summary>＋ Nueva lista</summary>
                <form action="{{ route('crear_lista') }}" method="POST" class="lista-crear">
                    @csrf
                    <input type="hidden" name="tipo" value="{{ $cfg['tipo_lista'] }}">
                    <input type="hidden" name="modulo" value="{{ $cfg['modulo'] }}">
                    <input type="text" name="nombre" maxlength="255" aria-label="Nombre de la nueva lista" placeholder="Nombre de la lista" required class="input-neon">
                    <button type="submit" class="btn-editar">Crear lista</button>
                </form>
            </details>
        </div>
    </nav>

    {{-- Cabecera de la sección actual --}}
    <div class="cabecera-seccion lista-actual">
        <h3 class="lista-subtitulo">
            {{ $tituloActual }}
            <span class="lista-total">{{ $items->total() }} {{ $items->total() === 1 ? $cfg['singular'] : $cfg['plural'] }}</span>
        </h3>

        @if($estaEnLista)
            <div class="lista-acciones">
                @if($listaActual)
                    <form action="{{ route('lista_visibilidad', $listaActual->id) }}" method="POST" class="lista-visibilidad">
                        @csrf
                        @method('PATCH')
                        <span class="lista-visibilidad-estado {{ $listaActual->publica ? 'es-publica' : '' }}">
                            <i class="fas {{ $listaActual->publica ? 'fa-globe' : 'fa-lock' }}" aria-hidden="true"></i>
                            {{ $listaActual->publica ? 'Pública: la ven quienes te siguen' : 'Privada: solo tú' }}
                        </span>
                        <button type="submit" class="btn-editar">{{ $listaActual->publica ? 'Hacerla privada' : 'Hacerla pública' }}</button>
                    </form>
                @endif
                <form action="{{ route('eliminar_lista', $tipo) }}" method="POST" onsubmit="return confirm('¿Seguro que quieres borrar esta lista?')">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="modulo" value="{{ $cfg['modulo'] }}">
                    <button type="submit" class="btn-borrar">Borrar lista</button>
                </form>
            </div>
        @endif
    </div>

    {{-- Listado --}}
    <div class="grid-peliculas">
        @forelse($items as $item)
            <div class="pelicula-item">
                <div class="card">
                    <a href="{{ route($cfg['ruta_detalle'], $item->{$cfg['id_externo']}) }}">
                        <img loading="lazy" src="{{ $cfg['poster']($item) }}" alt="Póster de {{ $item->{$cfg['nombre']} }}">
                        <span>{{ $item->{$cfg['nombre']} }}</span>
                    </a>
                    @if($estaEnLista)
                        <form action="{{ route('editar_lista', [$tipo, $cfg['tipo_lista'], $item->id]) }}" method="POST" class="form-quitar" onsubmit="return confirm('¿Quitar {{ $cfg['este'] }} de la lista?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-borrar-mini" aria-label="Quitar {{ $item->{$cfg['nombre']} }} de la lista">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>
                        </form>
                    @endif
                    @if(in_array($tipo, ['puntuadas', 'puntuados'], true) && isset($item->pivot->puntuacion))
                        <div class="card-nota" role="img" aria-label="Puntuación: {{ $item->pivot->puntuacion }} de 5">
                            @for($i = 1; $i <= 5; $i++)
                                <span class="estrella {{ $i <= $item->pivot->puntuacion ? 'rellena' : '' }}" aria-hidden="true">★</span>
                            @endfor
                            <span class="texto-puntuacion" aria-hidden="true">{{ $item->pivot->puntuacion }}/5</span>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <p class="lista-vacia">
                {{ $cfg['vacio'] }}
                <a href="{{ route($cfg['ruta_explorar']) }}">Explorar {{ $cfg['plural'] }}</a>
            </p>
        @endforelse
    </div>

    @if($items->hasPages())
        <div class="lista-paginacion">{{ $items->links('pagination::bootstrap-4') }}</div>
    @endif
</div>
