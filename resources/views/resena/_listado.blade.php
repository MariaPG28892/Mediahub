{{--
    Pantalla común de "Mis reseñas". Recibe $titulo, $resenas, $plural (para los textos), $datos (closure: reseña => [titulo, poster, ficha]) y $eliminarRoute.
--}}
@php
    $filtro = in_array(request('estado'), ['publicadas', 'pendientes'], true) ? request('estado') : 'todas';
    $publicadas = $resenas->where('aprobada', true)->count();
    $pendientes = $resenas->count() - $publicadas;
    $visibles = match ($filtro) {
        'publicadas' => $resenas->where('aprobada', true),
        'pendientes' => $resenas->where('aprobada', false),
        default => $resenas,
    };
    $pestanas = ['todas' => ['Todas', $resenas->count()], 'publicadas' => ['Publicadas', $publicadas], 'pendientes' => ['Pendientes', $pendientes]];
@endphp

<div class="perfil-container">
    <div class="cabecera-seccion">
        <h2 class="lista-titulo">{{ $titulo }}</h2>
        <a href="{{ route('perfil_usuario') }}" class="btn-editar">Volver al perfil</a>
    </div>

    @if($resenas->isNotEmpty())
        <nav class="lista-nav" aria-label="Filtrar mis reseñas">
            <ul class="lista-tabs">
                @foreach($pestanas as $clave => [$etiqueta, $n])
                    <li>
                        <a href="{{ request()->url() }}{{ $clave === 'todas' ? '' : '?estado='.$clave }}" class="lista-tab {{ $filtro === $clave ? 'activa' : '' }}" @if($filtro === $clave) aria-current="page" @endif>
                            {{ $etiqueta }} <span class="pestana-n">{{ $n }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="mis-resenas-nota">Una reseña queda <strong>pendiente</strong> hasta que un gestor la aprueba; mientras tanto solo la ves tú.</p>
        </nav>
    @endif

    <div class="mis-resenas-lista">
        @forelse($visibles as $resena)
            @php($d = $datos($resena))
            @include('layouts.mi-resena', [
                'resena' => $resena,
                'titulo' => $d['titulo'],
                'poster' => $d['poster'],
                'ficha' => $d['ficha'],
                'eliminarRoute' => $eliminarRoute,
            ])
        @empty
            <p class="resenas-vacio">
                @if($resenas->isEmpty())
                    Todavía no has escrito reseñas de {{ $plural }}. Entra en la ficha de cualquiera y cuéntanos qué te ha parecido.
                @else
                    No tienes reseñas {{ $filtro }} de {{ $plural }}.
                @endif
            </p>
        @endforelse
    </div>
</div>
<script src="{{ asset('assets/js/pages/detalle/resenas.js') }}" defer></script>
