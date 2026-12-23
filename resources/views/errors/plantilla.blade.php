@extends('layouts.app')

@section('title', trim($__env->yieldContent('titulo')))
@section('tiene_h1', '1')

@section('content')
    <div class="error-pagina">
        <p class="error-codigo">@yield('codigo')</p>
        <h1 class="error-titulo">@yield('titulo')</h1>
        <p class="error-texto">@yield('mensaje')</p>
        <div class="error-acciones">
            @yield('acciones')
            <a href="{{ auth()->check() ? route('inicio') : route('login') }}" class="error-boton">
                {{ auth()->check() ? 'Volver al inicio' : 'Ir al login' }}
            </a>
        </div>
    </div>
@endsection
