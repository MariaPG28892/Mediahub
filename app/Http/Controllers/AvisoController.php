<?php

namespace App\Http\Controllers;

class AvisoController extends Controller
{
    /** Bandeja de avisos del usuario; al abrirla quedan marcados como leídos. */
    public function index()
    {
        $usuario = auth()->user();

        $avisos = $usuario->notifications()->paginate(15);
        $nuevos = $usuario->unreadNotifications()->pluck('id')->all();

        $usuario->unreadNotifications()->update(['read_at' => now()]);

        return view('avisos.index', compact('avisos', 'nuevos'));
    }

    public function vaciar()
    {
        auth()->user()->notifications()->delete();

        return redirect()->route('avisos')->with('success', 'Avisos eliminados');
    }
}
