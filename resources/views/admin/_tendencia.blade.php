{{-- Variación respecto a la semana anterior. Variables: $actual, $anterior --}}
@php($dif = $actual - $anterior)
@if($dif !== 0)
    <span class="adm-tendencia {{ $dif > 0 ? 'sube' : 'baja' }}">
        <i class="fas {{ $dif > 0 ? 'fa-arrow-up' : 'fa-arrow-down' }}" aria-hidden="true"></i>
        {{ abs($dif) }}<span class="visualmente-oculto"> {{ $dif > 0 ? 'más' : 'menos' }} que la semana pasada</span>
    </span>
@endif
