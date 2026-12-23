@extends('layouts.app')

@section('title', 'Gestión avanzada de usuarios')

@section('styles')

<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">

@endsection

@section('content')

    <div class="contenedor-gestor">

        {{-- CABECERA --}}
        <div class="cabecera-gestor">
            <h2 class="titulo-gestor">
                Gestión avanzada de usuarios
            </h2>
            <a href="{{ route('admin_index') }}" class="boton-volver-gestor">
                Volver al panel
            </a>
        </div>

        {{-- BUSCADOR (filtra la tabla al escribir, sin salir de la página) --}}
        <div class="buscador-gestor" role="search">
            <input type="search" id="buscadorTabla" placeholder="Buscar por nombre, usuario o email..." aria-label="Buscar en la tabla de usuarios" class="input-busqueda-gestor" autocomplete="off">
        </div>

        {{-- DATA TABLE --}}
        <div class="contenedor-tabla-gestor">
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
                                    <span class="estado-bloqueado">Bloqueado</span>
                                @else
                                    <span class="estado-activo">Activo</span>
                                @endif
                            </td>
                            <td>{{ $usuario->ultimo_login }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="color:#ff4d6d;">
                                No se encontraron usuarios
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
@endsection

@section('scripts')

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>

<script src="{{ asset('assets/js/pages/admin/data-table-usuarios.js') }}"></script>

@endsection