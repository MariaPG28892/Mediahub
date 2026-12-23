{{--
    Barra de progreso con texto. Parámetros: $vistos, $total, $etiqueta (para lectores de pantalla), $grande (opcional)
--}}
@php
    $porcentaje = $total > 0 ? (int) round($vistos / $total * 100) : 0;
@endphp
<div @class(['progreso', 'progreso-grande' => !empty($grande)])>
    <div class="progreso-barra" role="progressbar" aria-label="{{ $etiqueta }}" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $vistos }}" aria-valuetext="{{ $vistos }} de {{ $total }} episodios vistos">
        <span style="width: {{ $porcentaje }}%"></span>
    </div>
    <span class="progreso-texto">{{ $vistos }}/{{ $total }} vistos{{ !empty($grande) ? " · {$porcentaje}%" : "" }}</span>
</div>
