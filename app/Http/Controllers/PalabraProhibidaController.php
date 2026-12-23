<?php

namespace App\Http\Controllers;

use App\Models\PalabraProhibida;
use App\Models\RegistroAccion;
use Illuminate\Http\Request;

/** Palabras que no se admiten en las reseñas. Solo para administradores. */
class PalabraProhibidaController extends Controller
{
    public function index()
    {
        $palabras = PalabraProhibida::orderBy('palabra')->get();

        return view('admin.palabras', compact('palabras'));
    }

    public function guardar(Request $request)
    {
        $request->merge(['palabra' => PalabraProhibida::normalizar(trim((string) $request->input('palabra')))]);

        $datos = $request->validate([
            'palabra' => ['required', 'string', 'min:2', 'max:60', 'regex:/^[a-z0-9][a-z0-9 ]*$/', 'unique:palabras_prohibidas,palabra'],
        ], [
            'palabra.required' => 'Escribe la palabra que quieres prohibir.',
            'palabra.min' => 'La palabra debe tener al menos 2 caracteres.',
            'palabra.regex' => 'Solo se admiten letras, números y espacios.',
            'palabra.unique' => 'Esa palabra ya está en la lista.',
        ]);

        PalabraProhibida::create($datos);
        RegistroAccion::registrar('palabra_prohibida', null, "Añadió «{$datos['palabra']}»");

        return back()->with('success', 'Palabra añadida');
    }

    public function eliminar($id)
    {
        $palabra = PalabraProhibida::findOrFail($id);
        $texto = $palabra->palabra;
        $palabra->delete();

        RegistroAccion::registrar('palabra_prohibida', null, "Quitó «{$texto}»");

        return back()->with('success', 'Palabra eliminada');
    }
}
