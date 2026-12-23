<nav class="navbar-arcade" aria-label="Principal">
    <div class="menu-toggle" onclick="toggleMenu()">
        <i class="fas fa-bars"></i>
    </div>
    <div class="navbar-menu">
        <div class="navbar-izquierda">
            <a href="{{ route('inicio') }}" class="nav-logo">MEDIAHUB</a>
        </div>
        
        <div class="navbar-centro">
            <a href="{{route('inicio_peliculas')}}" class="nav-link {{ request()->routeIs('inicio_peliculas', 'ver_detalle_pelicula') ? 'active' : '' }}" @if(request()->routeIs('inicio_peliculas', 'ver_detalle_pelicula')) aria-current="page" @endif>Películas</a>
            <a href="{{route('inicio_series')}}" class="nav-link {{ request()->routeIs('inicio_series', 'ver_detalle_serie') ? 'active' : '' }}" @if(request()->routeIs('inicio_series', 'ver_detalle_serie')) aria-current="page" @endif>Series</a>
            <a href="{{route('inicio_videojuegos')}}" class="nav-link {{ request()->routeIs('inicio_videojuegos', 'ver_detalle_videojuego') ? 'active' : '' }}" @if(request()->routeIs('inicio_videojuegos', 'ver_detalle_videojuego')) aria-current="page" @endif>Videojuegos</a>
            <a href="{{route('estrenos')}}" class="nav-link {{ request()->routeIs('estrenos') ? 'active' : '' }}" @if(request()->routeIs('estrenos')) aria-current="page" @endif>Estrenos</a>
            <a href="{{ route('usuarios_buscar') }}" class="nav-link {{ request()->routeIs('usuarios_buscar', 'perfil_publico') ? 'active' : '' }}" @if(request()->routeIs('usuarios_buscar', 'perfil_publico')) aria-current="page" @endif>Comunidad</a>
        </div>

        <div class="navbar-derecha">
            @auth
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('admin_index') }}" class="nav-link nav-panel {{ request()->is('admin*') ? 'active' : '' }}"><i class="fas fa-shield-alt" aria-hidden="true"></i> Panel admin</a>
                @elseif(auth()->user()->role === 'gestor')
                    <a href="{{ route('gestor_index') }}" class="nav-link nav-panel {{ request()->is('gestor*') ? 'active' : '' }}"><i class="fas fa-shield-alt" aria-hidden="true"></i> Panel gestor</a>
                @endif
            @endauth
            <a href="{{route('perfil_usuario')}}" class="nav-link {{ request()->is('perfil*', 'mis-listas*') ? 'active' : '' }}" @if(request()->is('perfil*')) aria-current="page" @endif>Perfil</a>

            <form method="POST" action="{{route('cerrar_sesion')}}">
                @csrf
                <button type="submit" class="nav-link logout-btn">
                    Cerrar sesión
                </button>
            </form>
        </div>
    </div>
</nav>
{{--Scripts para el menú hamburguesa--}}
<script>
function toggleMenu() {
    document.querySelector('.navbar-menu').classList.toggle('active');
}
</script>