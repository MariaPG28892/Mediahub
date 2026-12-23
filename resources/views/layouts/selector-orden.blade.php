{{-- Selector de orden de los catálogos (películas, series y videojuegos). Se lee con ?orden= --}}
<select name="orden" aria-label="Ordenar por" class="select-genero" id="selectOrden">
    <option value="popularidad" @selected(!in_array(request('orden'), ['nota', 'fecha']))>Más populares</option>
    <option value="nota" @selected(request('orden') === 'nota')>Mejor nota</option>
    <option value="fecha" @selected(request('orden') === 'fecha')>Más recientes</option>
    @if(!empty($conSiempre))
        <option value="siempre" @selected(request('orden') === 'siempre')>De siempre</option>
    @endif
</select>
