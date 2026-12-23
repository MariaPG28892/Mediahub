{{--
    Menú lateral de gestión, compartido por el panel de admin y el de gestor.
    Los contadores de pendientes ($panelContadores) los inyecta un View Composer (AppServiceProvider).
--}}
@php
    $esAdmin = auth()->user()->role === 'admin';
    $c = $panelContadores ?? ['peliculas' => 0, 'series' => 0, 'videojuegos' => 0, 'denuncias' => 0];
    $grupos = [
        ['titulo' => null, 'items' => [
            ['Resumen', 'fas fa-th-large', $esAdmin ? 'admin_index' : 'gestor_index', $esAdmin ? ['admin_index'] : ['gestor_index'], null],
        ]],
        ['titulo' => 'Moderación', 'items' => [
            ['Reseñas de películas', 'fas fa-film', $esAdmin ? 'admin_peliculas' : 'gestor_peliculas', ['admin_peliculas', 'gestor_peliculas'], $c['peliculas']],
            ['Reseñas de series', 'fas fa-video', $esAdmin ? 'admin_series' : 'gestor_series', ['admin_series', 'gestor_series'], $c['series']],
            ['Reseñas de videojuegos', 'fas fa-gamepad', $esAdmin ? 'admin_videojuegos' : 'gestor_videojuegos', ['admin_videojuegos', 'gestor_videojuegos'], $c['videojuegos']],
            ['Denuncias', 'fas fa-flag', 'denuncias_index', ['denuncias_index'], $c['denuncias']],
            ['Contenido oculto', 'fas fa-eye-slash', 'contenido_oculto', ['contenido_oculto'], null],
        ]],
        ['titulo' => 'Catálogo', 'items' => [
            ['Gestión del catálogo', 'fas fa-photo-video', 'catalogo_gestion', ['catalogo_gestion'], null],
        ]],
        ['titulo' => 'Usuarios', 'items' => array_values(array_filter([
            ['Usuarios', 'fas fa-users', $esAdmin ? 'admin_usuarios' : 'gestor_usuarios', ['admin_usuarios', 'admin_buscar_usuarios', 'gestor_usuarios'], null],
            $esAdmin ? ['Tabla de datos', 'fas fa-table', 'admin_index_data_table', ['admin_index_data_table'], null] : null,
        ]))],
    ];
    if ($esAdmin) {
        $grupos[] = ['titulo' => 'Sistema', 'items' => [
            ['Registro de acciones', 'fas fa-history', 'admin_registro', ['admin_registro'], null],
            ['Palabras prohibidas', 'fas fa-comment-slash', 'admin_palabras', ['admin_palabras'], null],
        ]];
    }
@endphp
<aside class="adm-menu" id="adm-menu" aria-label="Menú de gestión">
    <button type="button" class="adm-menu-toggle" id="adm-menu-toggle" aria-expanded="false" aria-controls="adm-menu-lista" hidden>
        <i class="fas fa-bars" aria-hidden="true"></i> Menú de gestión
    </button>
    <nav id="adm-menu-lista" class="adm-menu-lista" aria-label="Gestión del panel">
        @foreach($grupos as $g)
            <div class="adm-menu-grupo">
                @if($g['titulo'])<p class="adm-menu-titulo">{{ $g['titulo'] }}</p>@endif
                <ul>
                    @foreach($g['items'] as [$etiqueta, $icono, $ruta, $activas, $n])
                        @php $activo = request()->routeIs(...$activas); @endphp
                        <li>
                            <a href="{{ route($ruta) }}" @class(['adm-menu-enlace', 'activo' => $activo]) @if($activo) aria-current="page" @endif>
                                <i class="{{ $icono }}" aria-hidden="true"></i>
                                <span class="adm-menu-texto">{{ $etiqueta }}</span>
                                @if($n)<span class="adm-menu-n">{{ $n }}<span class="sr-only"> pendientes</span></span>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>
</aside>
<script src="{{ asset('assets/js/pages/gestor/menu-panel.js') }}" defer></script>
