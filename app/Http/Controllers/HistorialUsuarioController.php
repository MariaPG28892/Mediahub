<?php

namespace App\Http\Controllers;

use App\Models\DenunciaResena;
use App\Models\RegistroAccion;
use App\Models\ResenaPelicula;
use App\Models\ResenaSerie;
use App\Models\ResenaVideojuego;
use App\Models\User;
use Illuminate\Support\Collection;

/** Ficha de moderación de un usuario: estado, acciones del equipo sobre él, reseñas y denuncias. */
class HistorialUsuarioController extends Controller
{
    public function mostrar($id)
    {
        $usuario = User::findOrFail($id);

        // El gestor no gestiona a los administradores.
        if (auth()->user()->role !== 'admin' && $usuario->role === 'admin') {
            abort(403);
        }

        $acciones = RegistroAccion::where(fn ($q) => $q
                ->where('objetivo_user_id', $usuario->id)
                ->orWhere(fn ($q) => $q->whereNull('objetivo_user_id')->where('objetivo', $usuario->nombre_usuario)))
            ->latest('id')
            ->limit(40)
            ->get();

        $resenas = $this->resenas($usuario);
        $porEstado = ['aprobadas' => $resenas->where('aprobada', true)->count(), 'pendientes' => $resenas->where('aprobada', false)->count()];

        $denunciasRecibidas = $this->denunciasRecibidas($resenas);
        $denunciasHechas = DenunciaResena::where('user_id', $usuario->id)->count();

        return view('admin.historial_usuario', [
            'usuario' => $usuario,
            'acciones' => $acciones,
            'resenas' => $resenas->take(10),
            'totalResenas' => $resenas->count(),
            'porEstado' => $porEstado,
            'denunciasRecibidas' => $denunciasRecibidas,
            'denunciasHechas' => $denunciasHechas,
            'bloqueos' => $acciones->where('accion', 'bloquear')->count(),
        ]);
    }

    /** Todas las reseñas del usuario (película, serie y videojuego), de la más reciente a la más antigua. */
    private function resenas(User $usuario): Collection
    {
        $todas = collect();

        foreach (DenunciaResena::MODELOS as $tipo => [$modelo, $relacion, $campo, , $nombre, $icono]) {
            $modelo::with($relacion)->where('user_id', $usuario->id)->get()->each(function ($r) use ($todas, $tipo, $relacion, $campo, $nombre, $icono) {
                $r->tipo_clave = $tipo;
                $r->tipo_nombre = $nombre;
                $r->tipo_icono = $icono;
                $r->titulo_media = $r->$relacion?->$campo ?? 'Título no disponible';
                $todas->push($r);
            });
        }

        return $todas->sortByDesc('created_at')->values();
    }

    /** Cuántas denuncias han recibido las reseñas del usuario (todas, sea cual sea su estado). */
    private function denunciasRecibidas(Collection $resenas): int
    {
        $total = 0;

        foreach ($resenas->groupBy('tipo_clave') as $tipo => $grupo) {
            $total += DenunciaResena::where('tipo', $tipo)->whereIn('resena_id', $grupo->pluck('id'))->count();
        }

        return $total;
    }
}
