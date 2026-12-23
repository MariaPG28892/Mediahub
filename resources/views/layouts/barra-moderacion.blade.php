{{-- Barra de moderación de una ficha (solo gestor/admin).
     Variables: $oculta, $tipo (pelicula|serie|videojuego), $idMedia --}}
@if(in_array(auth()->user()->role, ['gestor', 'admin'], true))
    <div class="barra-moderacion {{ $oculta ? 'is-oculta' : '' }}" role="region" aria-label="Moderación del título">
        <p class="barra-moderacion-estado">
            <i class="fas {{ $oculta ? 'fa-eye-slash' : 'fa-eye' }}" aria-hidden="true"></i>
            <span><strong>Moderación</strong> · {{ $oculta ? 'Este título está oculto para los usuarios' : 'Este título es visible para los usuarios' }}</span>
        </p>
        <form method="POST" action="{{ route($tipo . ($oculta ? '_mostrar' : '_ocultar')) }}">
            @csrf
            <input type="hidden" name="{{ $tipo }}_id" value="{{ $idMedia }}">
            <button type="submit" class="barra-moderacion-btn">
                <i class="fas {{ $oculta ? 'fa-eye' : 'fa-eye-slash' }}" aria-hidden="true"></i>
                {{ $oculta ? 'Volver a mostrar' : 'Ocultar título' }}
            </button>
        </form>
    </div>
@endif
