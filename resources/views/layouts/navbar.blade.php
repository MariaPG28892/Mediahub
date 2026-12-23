<nav class="navbar-arcade" aria-label="Principal">
    <a href="{{ route('inicio') }}" class="nav-logo"><i class="fas fa-play-circle" aria-hidden="true"></i><span>MEDIA<b>HUB</b></span></a>
    <button type="button" class="menu-toggle" id="menu-toggle" aria-label="Abrir menú" aria-controls="navbar-menu" aria-expanded="false">
        <i class="fas fa-bars" aria-hidden="true"></i>
    </button>
    <div class="navbar-menu" id="navbar-menu">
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
            <a href="{{ route('avisos') }}" class="nav-link nav-avisos {{ request()->routeIs('avisos') ? 'active' : '' }}" @if(request()->routeIs('avisos')) aria-current="page" @endif aria-label="Avisos{{ $avisosSinLeer > 0 ? ', ' . $avisosSinLeer . ' sin leer' : '' }}">
                <i class="fas fa-bell" aria-hidden="true"></i><span class="nav-avisos-texto"> Avisos</span>
                @if($avisosSinLeer > 0)<span class="nav-avisos-n" aria-hidden="true">{{ $avisosSinLeer > 9 ? '9+' : $avisosSinLeer }}</span>@endif
            </a>
            <a href="{{route('perfil_usuario')}}" class="nav-link {{ request()->is('perfil*', 'mis-listas*') ? 'active' : '' }}" @if(request()->is('perfil*')) aria-current="page" @endif><i class="fas fa-user-circle" aria-hidden="true"></i> Perfil</a>

            <form method="POST" action="{{route('cerrar_sesion')}}">
                @csrf
                <button type="submit" class="nav-link logout-btn">
                    <i class="fas fa-sign-out-alt" aria-hidden="true"></i> Cerrar sesión
                </button>
            </form>
        </div>
    </div>
</nav>
<script src="{{ asset('assets/js/layouts/navbar.js') }}" defer></script>
