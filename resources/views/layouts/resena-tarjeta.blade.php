{{--
    Una reseña. Parámetros: $resena (con ->usuario y ->puntuacion), $propia (bool),
    y solo si es propia: $actualizarRoute, $eliminarRoute
--}}
@php
    $propia = $propia ?? false;
    $nota = (int) ($resena->puntuacion ?? 0);
    $nombre = $resena->usuario->name ?? 'Usuario';
@endphp
<article class="resena-tarjeta {{ $propia ? 'resena-propia' : '' }}"@isset($tipoVoto) id="resena-{{ $tipoVoto }}-{{ $resena->id }}"@endisset>
    <header class="resena-cabecera">
        <img class="resena-avatar" alt="" loading="lazy" src="{{ ($resena->usuario->foto ?? null) ? Storage::url($resena->usuario->foto) : Storage::url('default.png') }}">
        <div class="resena-autor">
            @if($propia || !($resena->usuario->id ?? null))
                <strong>{{ $propia ? 'Tu reseña' : $nombre }}</strong>
            @else
                <strong><a href="{{ route('perfil_publico', $resena->usuario->id) }}" class="resena-autor-enlace">{{ $nombre }}</a></strong>
            @endif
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
        @if($resena->spoiler)
            <span class="resena-estado estado-spoiler">Spoilers</span>
        @endif
        @if($propia)
            <span class="resena-estado {{ $resena->aprobada ? 'estado-publicada' : 'estado-pendiente' }}">
                {{ $resena->aprobada ? 'Publicada' : 'Pendiente de aprobación' }}
            </span>
        @endif
    </header>

    @if($resena->spoiler && !$propia)
        <details class="resena-spoiler">
            <summary><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> Esta reseña contiene spoilers. Pulsa para leerla</summary>
            <p class="resena-texto-nuevo">{{ $resena->contenido }}</p>
        </details>
    @else
        <p class="resena-texto-nuevo">{{ $resena->contenido }}</p>
    @endif

    @if(!$propia)
        <div class="resena-util">
            @auth
                <form method="POST" action="{{ route('votar_resena', [$tipoVoto, $resena->id]) }}">
                    @csrf
                    <button type="submit" class="resena-util-boton {{ $resena->voto_mio ? 'votado' : '' }}" aria-pressed="{{ $resena->voto_mio ? 'true' : 'false' }}">
                        <i class="fas fa-thumbs-up" aria-hidden="true"></i> Útil
                    </button>
                </form>
            @endauth
            @if($resena->votos_utiles > 0)
                <span class="resena-util-total">{{ $resena->votos_utiles }} {{ $resena->votos_utiles === 1 ? 'persona la ha encontrado útil' : 'personas la han encontrado útil' }}</span>
            @endif
            @auth
                @if($resena->denunciada_mia ?? false)
                    <span class="resena-denunciada"><i class="fas fa-flag" aria-hidden="true"></i> Denunciada</span>
                @else
                    <details class="resena-denuncia">
                        <summary><i class="far fa-flag" aria-hidden="true"></i> Denunciar</summary>
                        <form method="POST" action="{{ route('denunciar_resena', [$tipoVoto, $resena->id]) }}">
                            @csrf
                            <label for="motivo-{{ $tipoVoto }}-{{ $resena->id }}">Motivo</label>
                            <select id="motivo-{{ $tipoVoto }}-{{ $resena->id }}" name="motivo" required>
                                <option value="" disabled selected>Elige un motivo…</option>
                                @foreach(\App\Models\DenunciaResena::MOTIVOS as $clave => $texto)
                                    <option value="{{ $clave }}">{{ $texto }}</option>
                                @endforeach
                            </select>
                            <label for="comentario-{{ $tipoVoto }}-{{ $resena->id }}">Comentario (opcional)</label>
                            <textarea id="comentario-{{ $tipoVoto }}-{{ $resena->id }}" name="comentario" rows="2" maxlength="300"></textarea>
                            <button type="submit" class="resena-util-boton">Enviar denuncia</button>
                        </form>
                    </details>
                @endif
            @endauth
        </div>
    @endif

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
                    <label class="resena-spoiler-check">
                        <input type="checkbox" name="spoiler" value="1" @checked(old('contenido') !== null ? old('spoiler') : $resena->spoiler)>
                        Contiene spoilers
                    </label>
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
