<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'MediaHub')</title>
        <meta name="description" content="@yield('description', 'MediaHub: descubre películas, series y videojuegos, puntúalos, escribe reseñas y organiza tus listas.')">
        <meta name="theme-color" content="#0b0b14">
        <link rel="icon" href="{{ Storage::url('favicon.ico') }}">
        <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-layouts.css') }}">
        <link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-login.css') }}">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
        @yield('styles')
    </head>

    <body class="hold-transition sidebar-mini">

    <a href="#contenido" class="saltar-contenido">Saltar al contenido</a>

    <div class="wrapper">

        {{-- NAVBAR --}}
        @auth
            @include('layouts.navbar')
        @endauth

        @include('layouts.mensajes')
        
        {{-- CONTENIDO --}}
        <main id="contenido" class="content-wrapper" style="overflow: visible; transform: none;">
            @if(! $__env->hasSection('tiene_h1'))
                <h1 class="solo-lectores">@yield('title', 'MediaHub')</h1>
            @endif
            <section class="content">
                @yield('content')
            </section>
        </main>

        {{-- FOOTER --}}
        @include('layouts.footer')

    </div>


    @yield('scripts')

    </body>
</html>