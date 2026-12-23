<?php

namespace App\Http\Controllers;

use App\Models\DenunciaResena;
use App\Models\RegistroAccion;
use App\Services\AvisosModeracion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DenunciaResenaController extends Controller
{
    /**
     * Un usuario denuncia una reseña publicada de otra persona. Solo una denuncia por usuario y reseña.
     */
    public function guardar(Request $request, string $tipo, int $id)
    {
        $modelo = DenunciaResena::MODELOS[$tipo][0] ?? abort(404);
        $resena = $modelo::where('id', $id)->where('aprobada', true)->firstOrFail();

        if ($resena->user_id === Auth::id()) {
            abort(403);
        }

        $datos = $request->validate([
            'motivo' => ['required', 'in:' . implode(',', array_keys(DenunciaResena::MOTIVOS))],
            'comentario' => ['nullable', 'string', 'max:300'],
        ], ['motivo.required' => 'Elige un motivo para la denuncia.']);

        DenunciaResena::firstOrCreate(
            ['user_id' => Auth::id(), 'tipo' => $tipo, 'resena_id' => $id],
            ['motivo' => $datos['motivo'], 'comentario' => $datos['comentario'] ?? null, 'estado' => 'pendiente']
        );

        return redirect()->to(url()->previous() . '#resena-' . $tipo . '-' . $id)
            ->with('success', 'Gracias, hemos recibido tu denuncia. Un gestor la revisará.');
    }

    /**
     * Cola de denuncias pendientes para admin y gestor, agrupadas por reseña.
     */
    public function index()
    {
        $denuncias = DenunciaResena::pendientes()->with('denunciante')->oldest()->get()
            ->groupBy(fn ($d) => $d->tipo . '-' . $d->resena_id);

        $items = collect();
        foreach (DenunciaResena::MODELOS as $tipo => [$modelo, $relacion, $campo, , $nombre, $icono]) {
            $grupos = $denuncias->filter(fn ($g) => $g->first()->tipo === $tipo);
            if ($grupos->isEmpty()) {
                continue;
            }
            $resenas = $modelo::with(['usuario', $relacion])->whereIn('id', $grupos->map(fn ($g) => $g->first()->resena_id))->get()->keyBy('id');

            foreach ($grupos as $grupo) {
                $resena = $resenas->get($grupo->first()->resena_id);
                if (! $resena) {
                    continue;
                }
                $items->push([
                    'tipo' => $tipo, 'nombreTipo' => $nombre, 'icono' => $icono,
                    'titulo' => $resena->$relacion?->$campo ?? $nombre,
                    'resena' => $resena, 'denuncias' => $grupo, 'ultima' => $grupo->max('created_at'),
                ]);
            }
        }

        $items = $items->sortByDesc(fn ($i) => $i['denuncias']->count() * 1000000000 + $i['ultima']->timestamp)->values();

        return view('gestor.denuncias', ['items' => $items, 'motivos' => DenunciaResena::MOTIVOS]);
    }

    /**
     * La reseña está bien: se descartan todas sus denuncias pendientes.
     */
    public function descartar(string $tipo, int $id)
    {
        abort_unless(isset(DenunciaResena::MODELOS[$tipo]), 404);

        $consulta = DenunciaResena::pendientes()->where('tipo', $tipo)->where('resena_id', $id);
        $denunciantes = (clone $consulta)->with('denunciante')->get()->pluck('denunciante')->filter();
        $total = $consulta->update(['estado' => 'descartada']);

        if ($total > 0) {
            $resena = DenunciaResena::MODELOS[$tipo][0]::find($id);
            AvisosModeracion::denunciaRevisada($denunciantes, $resena ? AvisosModeracion::titulo($resena, $tipo) : 'MediaHub', false);
            RegistroAccion::registrar('descartar_denuncia', null, "{$total} sobre una reseña de {$tipo}");
        }

        return back()->with('success', 'Denuncia descartada');
    }

    /**
     * La denuncia es fundada: se elimina la reseña (y con ella sus denuncias y votos).
     */
    public function eliminarResena(string $tipo, int $id)
    {
        $modelo = DenunciaResena::MODELOS[$tipo][0] ?? abort(404);
        $resena = $modelo::with('usuario')->find($id);

        if ($resena) {
            $autor = $resena->usuario?->nombre_usuario;
            $pendientes = DenunciaResena::pendientes()->where('tipo', $tipo)->where('resena_id', $id)->with('denunciante')->get();
            $motivo = $pendientes->pluck('motivo')->countBy()->sortDesc()->keys()->first();
            AvisosModeracion::resenaEliminada($resena, $tipo, $motivo ? mb_strtolower(DenunciaResena::MOTIVOS[$motivo] ?? $motivo) : null);
            AvisosModeracion::denunciaRevisada($pendientes->pluck('denunciante')->filter(), AvisosModeracion::titulo($resena, $tipo), true);
            $resena->delete();
            RegistroAccion::registrar('eliminar_resena', $autor, "1 reseña de {$tipo} (denunciada)", $resena->user_id);
        }

        return back()->with('success', 'Reseña eliminada');
    }
}
