<footer class="pie-arcade">
    <div class="pie-contenido">

        {{-- MARCA --}}
        <div class="pie-marca">
            <h2 class="marca-pie"><i class="fas fa-film" aria-hidden="true"></i> MediaHub</h2>
            <p>Explora películas, series y videojuegos como nunca antes.</p>
        </div>

        {{-- ENLACES --}}
        @auth
            <nav class="pie-enlaces" aria-label="Enlaces del pie">
                <a href="{{ route('inicio_peliculas') }}">Películas</a>
                <a href="{{ route('inicio_series') }}">Series</a>
                <a href="{{ route('inicio_videojuegos') }}">Videojuegos</a>
                <a href="{{ route('estrenos') }}">Estrenos</a>
                <a href="{{ route('usuarios_buscar') }}">Comunidad</a>
                <a href="{{ route('lista_index') }}">Mis listas</a>
                <a href="{{ route('perfil_usuario') }}">Perfil</a>
            </nav>
        @endauth

        {{-- REDES --}}
        <div class="seccion-redes">
            <a href="#" aria-label="MediaHub en GitHub"><i class="fab fa-github" aria-hidden="true"></i></a>
            <a href="#" aria-label="MediaHub en Twitter"><i class="fab fa-twitter" aria-hidden="true"></i></a>
            <a href="#" aria-label="MediaHub en Instagram"><i class="fab fa-instagram" aria-hidden="true"></i></a>
        </div>

        {{-- CRÉDITOS --}}
        <p class="pie-creditos">
            Datos e imágenes de <a href="https://www.themoviedb.org/" target="_blank" rel="noopener noreferrer">TMDB<span class="solo-lectores"> (se abre en una pestaña nueva)</span></a>
            y <a href="https://rawg.io/" target="_blank" rel="noopener noreferrer">RAWG<span class="solo-lectores"> (se abre en una pestaña nueva)</span></a>.
            Este producto usa la API de TMDB pero no está avalado ni certificado por TMDB.
        </p>
    </div>

    <div class="parte-inferior">
        <p>© {{ date('Y') }} MediaHub · Hecho en Laravel</p>
        <a href="#contenido" class="pie-subir"><i class="fas fa-arrow-up" aria-hidden="true"></i> Volver arriba</a>
    </div>
</footer>
