{{-- Ficha de datos. Parámetro: $items = ['Etiqueta' => 'texto' | ['a','b'] | null]; se omiten los vacíos --}}
@php
    $filas = collect($items ?? [])
        ->map(fn ($v) => is_array($v) ? implode(', ', array_filter($v)) : $v)
        ->filter(fn ($v) => $v !== null && $v !== '');
@endphp
@if($filas->isNotEmpty())
    <dl class="ficha-datos">
        @foreach($filas as $etiqueta => $valor)
            <div class="ficha-dato">
                <dt>{{ $etiqueta }}</dt>
                <dd>{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>
@endif
