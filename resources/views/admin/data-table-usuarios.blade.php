@extends('layouts.app')

@section('title', 'Gestión avanzada de usuarios')

@section('styles')

<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">

<link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables/css/jquery.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/datatables/buttons.dataTables.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/vendor/datatables/responsive.dataTables.min.css') }}">

@endsection

@section('content')

    <div class="adm-layout">
    @include('layouts.panel-menu')
    <div class="perfil-container gestor-container adm adm-tabla-pagina">

        {{-- CABECERA --}}
        <header class="adm-cabecera">
            <div>
                <h2 class="gestor-titulo">Tabla de datos de usuarios</h2>
                <p class="adm-sub">{{ $usuarios->count() }} {{ $usuarios->count() === 1 ? 'usuario' : 'usuarios' }} · ordena por cualquier columna y descarga en Excel o PDF</p>
            </div>
            <a href="{{ route('admin_index') }}" class="gestor-atras">Volver al panel</a>
        </header>

        {{-- BUSCADOR (filtra la tabla al escribir, sin salir de la página) --}}
        <div class="adm-buscador buscador-gestor" role="search">
            <input type="search" id="buscadorTabla" placeholder="Buscar por nombre, usuario o email..." aria-label="Buscar en la tabla de usuarios" class="input-busqueda-gestor" autocomplete="off">
        </div>

        {{-- DATA TABLE --}}
        <section class="perfil-seccion adm-panel contenedor-tabla-gestor" aria-label="Tabla de usuarios">
            <table id="tablaUsuarios" class="tabla-gestor">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Rol</th>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Email</th>
                        <th>Estado</th>
                        <th>Último login</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($usuarios as $usuario)
                        <tr>
                            <td>{{ $usuario->id }}</td>
                            <td>{{ ucfirst($usuario->role) }}</td>
                            <td>{{ $usuario->name }}</td>
                            <td>{{ $usuario->nombre_usuario }}</td>
                            <td>{{ $usuario->email }}</td>
                            <td>
                                @if($usuario->bloqueado)
                                    <span class="adm-chip adm-chip-rojo">Bloqueado</span>
                                @else
                                    <span class="adm-chip adm-chip-verde">Activo</span>
                                @endif
                            </td>
                            <td data-order="{{ $usuario->ultimo_login?->format('Y-m-d H:i:s') }}">
                                {{ $usuario->ultimo_login?->format('d/m/Y H:i') ?? 'Nunca' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="estado-bloqueado">
                                No se encontraron usuarios
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

    </div>
    </div>
@endsection

@section('scripts')

<script src="{{ asset('adminlte/plugins/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/datatables-buttons/js/dataTables.buttons.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/jszip/jszip.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/pdfmake/pdfmake.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/pdfmake/vfs_fonts.js') }}"></script>
<script src="{{ asset('adminlte/plugins/datatables-buttons/js/buttons.html5.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>

<script src="{{ asset('assets/js/pages/admin/data-table-usuarios.js') }}"></script>

@endsection