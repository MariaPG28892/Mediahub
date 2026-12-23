{{--
    Formulario de bloqueo con duración y motivo. Parámetros: $user, $accion (URL del POST).
    Es un <details> para no cargar la lista de usuarios de formularios abiertos y funcionar sin JavaScript.
--}}
<details class="adm-bloqueo">
    <summary class="gestor-btn gestor-btn-rechazar"><i class="fas fa-ban" aria-hidden="true"></i> Bloquear</summary>
    <form method="POST" action="{{ $accion }}" class="adm-bloqueo-form">
        @csrf
        <label for="dias-{{ $user->id }}">Duración</label>
        <select name="dias" id="dias-{{ $user->id }}">
            @foreach(\App\Services\BloqueoUsuarios::DURACIONES as $dias => $texto)
                <option value="{{ $dias }}" @selected($dias === 7)>{{ $texto }}</option>
            @endforeach
        </select>
        <label for="motivo-{{ $user->id }}">Motivo <span class="adm-nota">(opcional, lo verá el usuario)</span></label>
        <input type="text" name="motivo" id="motivo-{{ $user->id }}" maxlength="200" placeholder="Ej.: lenguaje ofensivo en reseñas" autocomplete="off">
        <button type="submit" class="gestor-btn gestor-btn-rechazar">Confirmar bloqueo</button>
    </form>
</details>
