@extends('layouts.app')

@section('title', 'Gestión de videojuegos')

@section('styles')
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-perfil.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/mediahub-gestion.css') }}">
@endsection

@section('content')
    @include('gestor._moderacion')
@endsection

@section('scripts')
<script src="{{ asset('assets/js/pages/gestor/moderacion.js') }}" defer></script>
@endsection
