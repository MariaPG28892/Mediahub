@php
    $esAdmin = auth()->user()->role === 'admin';
    $volver = $esAdmin ? route('admin_index') : route('gestor_index');
    $pestanas = [
        'peliculas' => ['Películas', 'fas fa-film', $esAdmin ? 'admin_peliculas' : 'gestor_peliculas'],
        'series' => ['Series', 'fas fa-video', $esAdmin ? 'admin_series' : 'gestor_series'],
        'videojuegos' => ['Videojuegos', 'fas fa-gamepad', $esAdmin ? 'admin_videojuegos' : 'gestor_videojuegos'],
    ];
    [$nombreTipo, $icono] = $pestanas[$tipo];
    $pagina = $resenas->pluck('id')->all();
@endphp
<div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm">
    <header class="adm-cabecera">
        <div>
            <h2 class="gestor-titulo">Moderar reseñas</h2>
            <p class="adm-sub">{{ $resenas->total() }} {{ $resenas->total() === 1 ? 'pendiente' : 'pendientes' }} en {{ strtolower($nombreTipo) }}</p>
        </div>
        <div class="adm-cab-acciones">
            @if($esAdmin)
                <a href="{{ route('admin_exportar_resenas', ['estado' => 'pendientes']) }}" class="adm-exportar"><i class="fas fa-file-excel" aria-hidden="true"></i> Exportar pendientes</a>
                <a href="{{ route('admin_exportar_resenas') }}" class="adm-exportar"><i class="fas fa-file-excel" aria-hidden="true"></i> Exportar todas</a>
            @endif
            <a href="{{ $volver }}" class="gestor-atras">Volver al panel</a>
        </div>
    </header>

    <nav class="adm-filtros" aria-label="Tipo de reseña">
        @foreach($pestanas as $clave => [$nombre, $ic, $ruta])
            <a href="{{ route($ruta) }}" class="adm-filtro {{ $clave === $tipo ? 'activo' : '' }}" @if($clave === $tipo) aria-current="page" @endif>
                <i class="{{ $ic }}" aria-hidden="true"></i> {{ $nombre }} <span>{{ $pendientes[$clave] }}</span>
            </a>
        @endforeach
    </nav>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if($resenas->count())
        <form method="POST" action="{{ route('resenas_masivo', $tipo) }}" id="form-masivo" data-moderacion>
            @csrf
            <input type="hidden" name="accion" value="" data-accion>

            <div class="adm-masivo" role="group" aria-label="Acciones sobre las reseñas seleccionadas">
                <label class="adm-check">
                    <input type="checkbox" data-todas>
                    <span>Seleccionar todas</span>
                </label>
                <span class="adm-masivo-n" aria-live="polite"><strong data-contador>0</strong> seleccionadas</span>
                <button type="button" class="gestor-btn gestor-btn-aprobar" data-masivo="aprobar" disabled><i class="fas fa-check" aria-hidden="true"></i> Aprobar seleccionadas</button>
                <button type="button" class="gestor-btn adm-btn-peligro" data-masivo="eliminar" disabled><i class="fas fa-trash" aria-hidden="true"></i> Eliminar seleccionadas</button>
            </div>

            <div class="adm-moderar-lista">
                @foreach($resenas as $resena)
                    <article class="adm-resena">
                        <label class="adm-check adm-resena-check">
                            <input type="checkbox" name="ids[]" value="{{ $resena->id }}" data-fila>
                            <span class="visualmente-oculto">Seleccionar la reseña de {{ $resena->usuario->nombre_usuario ?? $resena->usuario->name }}</span>
                        </label>
                        <div class="adm-resena-cuerpo">
                            <div class="adm-pendiente-cab">
                                <img alt="" loading="lazy" src="{{ $resena->usuario->foto ? Storage::url($resena->usuario->foto) : Storage::url('default.png') }}" class="gestor-avatar adm-resena-avatar">
                                <strong>{{ $resena->usuario->nombre_usuario ?? $resena->usuario->name }}</strong>
                                <span class="adm-tipo"><i class="{{ $icono }}" aria-hidden="true"></i> {{ $resena->{$relacion}->titulo ?? $nombreTipo }}</span>
                                <time class="adm-nota" datetime="{{ $resena->created_at->toDateString() }}" title="{{ $resena->created_at->format('d/m/Y H:i') }}">{{ $resena->created_at->locale('es')->diffForHumans() }}</time>
                                @if($resena->spoiler)
                                    <span class="adm-chip adm-chip-rojo"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> Marcada como spoiler</span>
                                @endif
                            </div>
                            <p class="adm-resena-texto">{{ $resena->contenido }}</p>
                        </div>
                        <div class="adm-pendiente-acciones">
                            <button type="submit" form="aprobar-{{ $resena->id }}" class="gestor-btn gestor-btn-aprobar">Aprobar</button>
                            <button type="submit" form="eliminar-{{ $resena->id }}" class="gestor-btn adm-btn-peligro">Eliminar</button>
                        </div>
                    </article>
                @endforeach
            </div>
        </form>

        {{-- formularios individuales (fuera del formulario masivo) --}}
        @foreach($resenas as $resena)
            <form id="aprobar-{{ $resena->id }}" method="POST" action="{{ route('aprobar_resenas', [$tipo, $resena->id]) }}">@csrf</form>
            <form id="eliminar-{{ $resena->id }}" method="POST" action="{{ route('eliminar_resenas_gestor', [$tipo, $resena->id]) }}" onsubmit="return confirm('¿Eliminar esta reseña?')">@csrf @method('DELETE')</form>
        @endforeach
    @else
        <p class="adm-vacio"><i class="fas fa-check-circle" aria-hidden="true"></i> No hay reseñas pendientes de {{ strtolower($nombreTipo) }}. Todo al día.</p>
    @endif

    <div class="d-flex justify-content-center mt-3">
        {{ $resenas->links('pagination::bootstrap-4') }}
    </div>
</div>
    </div>
