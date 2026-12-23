@extends('layouts.app')

@section('title', 'Denuncias')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    @php $volver = auth()->user()->role === 'admin' ? route('admin_index') : route('gestor_index'); @endphp
    <div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm">
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Denuncias</h2>
                <p class="adm-sub">{{ $items->count() }} {{ $items->count() === 1 ? 'reseña denunciada' : 'reseñas denunciadas' }} pendientes de revisar</p>
            </div>
            <a href="{{ $volver }}" class="gestor-atras">Volver al panel</a>
        </header>

        @forelse($items as $i)
            @php $r = $i['resena']; @endphp
            <article class="adm-denuncia">
                <div class="adm-pendiente-cab">
                    <span class="adm-tipo"><i class="{{ $i['icono'] }}" aria-hidden="true"></i> {{ $i['nombreTipo'] }}</span>
                    <strong>{{ $i['titulo'] }}</strong>
                    <span class="adm-nota">Reseña de {{ $r->usuario->nombre_usuario ?? $r->usuario->name }} · {{ $r->created_at->locale('es')->diffForHumans() }}</span>
                    <span class="adm-chip adm-chip-rojo">{{ $i['denuncias']->count() }} {{ $i['denuncias']->count() === 1 ? 'denuncia' : 'denuncias' }}</span>
                </div>
                <p class="adm-resena-texto">{{ $r->contenido }}</p>

                <ul class="adm-denuncia-motivos" aria-label="Motivos de la denuncia">
                    @foreach($i['denuncias'] as $d)
                        <li>
                            <span class="adm-chip">{{ $motivos[$d->motivo] ?? $d->motivo }}</span>
                            <span class="adm-nota">{{ $d->denunciante->nombre_usuario ?? 'Usuario eliminado' }}{{ $d->comentario ? ': ' . $d->comentario : '' }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="adm-pendiente-acciones">
                    <form method="POST" action="{{ route('denuncias_descartar', [$i['tipo'], $r->id]) }}">
                        @csrf
                        <button type="submit" class="gestor-btn gestor-btn-aprobar"><i class="fas fa-check" aria-hidden="true"></i> La reseña está bien</button>
                    </form>
                    <form method="POST" action="{{ route('denuncias_eliminar', [$i['tipo'], $r->id]) }}" onsubmit="return confirm('¿Eliminar esta reseña? Esta acción no se puede deshacer.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="gestor-btn adm-btn-peligro"><i class="fas fa-trash" aria-hidden="true"></i> Eliminar reseña</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="adm-vacio"><i class="fas fa-check-circle" aria-hidden="true"></i> No hay denuncias pendientes. Todo en orden.</p>
        @endforelse
    </div>
    </div>
@endsection
