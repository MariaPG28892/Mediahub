{{--
    Una reseña. Parámetros: $resena (con ->usuario y ->puntuacion), $propia (bool),
    y solo si es propia: $actualizarRoute, $eliminarRoute
--}}
@php
    $propia = $propia ?? false;
    $nota = (int) ($resena->puntuacion ?? 0);
    $nombre = $resena->usuario->name ?? 'Usuario';
@endphp
<article class="resena-tarjeta {{ $propia ? 'resena-propia' : '' }}">
    <header class="resena-cabecera">
        <img class="resena-avatar" alt="" loading="lazy" src="{{ ($resena->usuario->foto ?? null) ? Storage::url($resena->usuario->foto) : Storage::url('default.png') }}">
        <div class="resena-autor">
            <strong>{{ $propia ? 'Tu reseña' : $nombre }}</strong>
            <time datetime="{{ $resena->created_at->toDateString() }}" title="{{ $resena->created_at->format('d/m/Y H:i') }}">
                {{ $resena->created_at->locale('es')->diffForHumans() }}
            </time>
        </div>
        @if($nota >= 1)
            <div class="resena-estrellas">
                <span class="sr-only">Puntuación: {{ $nota }} de 5</span>
                @for($i = 1; $i <= 5; $i++)
                    <i class="fas fa-star {{ $i <= $nota ? 'activa' : '' }}" aria-hidden="true"></i>
                @endfor
            </div>
        @endif
        @if($propia)
            <span class="resena-estado {{ $resena->aprobada ? 'estado-publicada' : 'estado-pendiente' }}">
                {{ $resena->aprobada ? 'Publicada' : 'Pendiente de aprobación' }}
            </span>
        @endif
    </header>

    <p class="resena-texto-nuevo">{{ $resena->contenido }}</p>

    @if($propia)
        @if(!$resena->aprobada)
            <p class="resena-aviso">Solo tú ves esta reseña hasta que un gestor la apruebe.</p>
        @endif
        <div class="resena-acciones">
            <details class="resena-editar">
                <summary><i class="fas fa-pen" aria-hidden="true"></i> Editar</summary>
                <form method="POST" action="{{ route($actualizarRoute, $resena->id) }}">
                    @csrf
                    @method('PUT')
                    <label class="sr-only" for="editar-resena">Texto de tu reseña</label>
                    <textarea id="editar-resena" name="contenido" rows="4" maxlength="1000" required minlength="3" data-contador="contador-editar">{{ old('contenido', $resena->contenido) }}</textarea>
                    <div class="resena-pie-form">
                        <span class="resena-contador" id="contador-editar" aria-live="polite"></span>
                        <button type="submit" class="reseña-btn">Guardar cambios</button>
                    </div>
                    <p class="resena-aviso">Al editarla volverá a revisarla un gestor.</p>
                </form>
            </details>
            <form method="POST" action="{{ route($eliminarRoute, $resena->id) }}" data-confirmar="¿Seguro que quieres borrar tu reseña?">
                @csrf
                @method('DELETE')
                <input type="hidden" name="origen" value="ficha">
                <button type="submit" class="resena-borrar"><i class="fas fa-trash" aria-hidden="true"></i> Borrar</button>
            </form>
        </div>
    @endif
</article>
