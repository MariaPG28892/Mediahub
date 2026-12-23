<?php

namespace App\Http\Controllers;

use App\Models\RegistroAccion;
use App\Models\User;
use App\Services\AvisosModeracion;
use App\Services\BloqueoUsuarios;
use App\Services\PanelAdmin;
use App\Models\ResenaPelicula;
use App\Models\ResenaSerie;
use App\Models\ResenaVideojuego;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * Mostrar en el index todos los datos como estadísticas de usuarios, reseña y contenido
     */
    public function index(PanelAdmin $panel)
    {
        return view('admin.index', [
            'resumen' => $panel->resumen(),
            'registros' => $panel->registrosPorSemana(),
            'resenasSemana' => $panel->resenasPorSemana(),
            'masGuardados' => $panel->masGuardados(),
            'pendientes' => $panel->pendientesRecientes(),
            'usuariosRecientes' => $panel->usuariosRecientes(),
            'atencion' => $panel->atencion(),
            'comunidad' => $panel->comunidad(),
            'porRol' => $panel->usuariosPorRol(),
            'porCatalogo' => $panel->resenasPorCatalogo(),
            'masResenados' => $panel->masResenados(),
            'ultimasAcciones' => $panel->ultimasAcciones(),
        ]);
    }

    /**
     * Función para listar los usuarios, con búsqueda y filtros por rol y estado.
     */
    public function usuarios(Request $request)
    {
        return $this->listado($request);
    }

    /**
     * Función para buscar usuarios (se mantiene la ruta de búsqueda; usa el mismo listado filtrado).
     */
    public function buscarUsuarios(Request $request)
    {
        return $this->listado($request);
    }

    /**
     * Consulta de usuarios con los filtros de búsqueda, rol y estado (la comparten el listado y la exportación).
     */
    private function consultaUsuarios(Request $request): array
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $rol = in_array($request->query('rol'), ['usuario', 'gestor', 'admin'], true) ? $request->query('rol') : null;
        $estado = in_array($request->query('estado'), ['activo', 'bloqueado'], true) ? $request->query('estado') : null;

        $consulta = User::query()
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($q) use ($buscar) {
                    $q->where('nombre_usuario', 'like', "%{$buscar}%")
                        ->orWhere('name', 'like', "%{$buscar}%")
                        ->orWhere('email', 'like', "%{$buscar}%");
                });
            })
            ->when($rol, fn ($q) => $q->where('role', $rol))
            ->when($estado, fn ($q) => $q->where('bloqueado', $estado === 'bloqueado'))
            ->orderByDesc('id');

        return [$consulta, $buscar, $rol, $estado];
    }

    private function listado(Request $request)
    {
        [$consulta, $buscar, $rol, $estado] = $this->consultaUsuarios($request);

        $usuarios = $consulta->paginate(15)->withQueryString();

        $totales = [
            'todos' => User::count(),
            'usuario' => User::where('role', 'usuario')->count(),
            'gestor' => User::where('role', 'gestor')->count(),
            'admin' => User::where('role', 'admin')->count(),
            'bloqueados' => User::where('bloqueado', true)->count(),
        ];

        return view('admin.usuarios', compact('usuarios', 'buscar', 'rol', 'estado', 'totales'));
    }

    /**
     * Exporta a CSV (abre en Excel) los usuarios, respetando la búsqueda y los filtros del listado.
     */
    public function exportarUsuarios(Request $request)
    {
        [$consulta] = $this->consultaUsuarios($request);

        return $this->descargarCsv('usuarios', ['ID', 'Usuario', 'Nombre', 'Email', 'Rol', 'Estado', 'Registro', 'Último acceso'], function () use ($consulta) {
            foreach ($consulta->lazyById() as $u) {
                yield [$u->id, $u->nombre_usuario, $u->name, $u->email, $u->role, $u->bloqueado ? 'Bloqueado' : 'Activo',
                    $u->created_at?->format('Y-m-d H:i'), $u->ultimo_login ? Carbon::parse($u->ultimo_login)->format('Y-m-d H:i') : ''];
            }
        });
    }

    /**
     * Exporta a CSV las reseñas de los tres catálogos (pendientes, aprobadas o todas).
     */
    public function exportarResenas(Request $request)
    {
        $estado = in_array($request->query('estado'), ['pendientes', 'aprobadas'], true) ? $request->query('estado') : 'todas';

        return $this->descargarCsv('resenas-' . $estado, ['Tipo', 'Título', 'Usuario', 'Reseña', 'Spoiler', 'Aprobada', 'Fecha'], function () use ($estado) {
            foreach ([['Película', ResenaPelicula::class, 'pelicula', 'titulo'], ['Serie', ResenaSerie::class, 'serie', 'titulo'], ['Videojuego', ResenaVideojuego::class, 'videojuego', 'nombre']] as [$tipo, $modelo, $relacion, $campo]) {
                $consulta = $modelo::with(['usuario', $relacion])
                    ->when($estado === 'pendientes', fn ($q) => $q->where('aprobada', false))
                    ->when($estado === 'aprobadas', fn ($q) => $q->where('aprobada', true))
                    ->latest();

                foreach ($consulta->get() as $r) {
                    yield [$tipo, $r->$relacion?->$campo, $r->usuario?->nombre_usuario, $r->contenido, $r->spoiler ? 'Sí' : 'No',
                        $r->aprobada ? 'Sí' : 'No', $r->created_at?->format('Y-m-d H:i')];
                }
            }
        });
    }

    /**
     * Exporta a CSV el registro de acciones.
     */
    public function exportarRegistro()
    {
        return $this->descargarCsv('registro-acciones', ['Fecha', 'Quién', 'Acción', 'Sobre', 'Detalle'], function () {
            foreach (RegistroAccion::latest('id')->lazyById() as $r) {
                yield [$r->created_at?->format('Y-m-d H:i'), $r->actor, RegistroAccion::ACCIONES[$r->accion][0] ?? $r->accion, $r->objetivo, $r->detalle];
            }
        });
    }

    /**
     * Descarga un CSV con BOM y separador ";" para que Excel lo abra bien en español. Las celdas que empiezan
     * por =, +, - o @ se neutralizan para evitar inyección de fórmulas.
     */
    private function descargarCsv(string $nombre, array $cabecera, \Closure $filas)
    {
        $limpiar = fn ($v) => is_string($v) && $v !== '' && str_contains('=+-@', $v[0]) ? "'" . $v : $v;

        return response()->streamDownload(function () use ($cabecera, $filas, $limpiar) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, $cabecera, ';');
            foreach ($filas() as $fila) {
                fputcsv($salida, array_map($limpiar, $fila), ';');
            }
            fclose($salida);
        }, $nombre . '-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Registro de acciones de moderación y administración.
     */
    public function registro(Request $request)
    {
        $accion = array_key_exists($request->query('accion'), RegistroAccion::ACCIONES) ? $request->query('accion') : null;

        $registros = RegistroAccion::query()
            ->when($accion, fn ($q) => $q->where('accion', $accion))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.registro', compact('registros', 'accion'));
    }

    /**
     * Función para cambiar el rol a los usuarios si eres administrador y que no puedan cambiarte el rol.
     */
    public function cambiarRol(Request $request, $id)
    {
        $request->validate(['role' => ['required', 'in:usuario,gestor,admin']]);

        $user = User::findOrFail($id);

        if ($user->role === 'admin' && $request->role !== 'admin') {
            return back()->with('error', 'No puedes modificar otro admin');
        }

        $antes = $user->role;
        $user->role = $request->role;
        $user->save();

        RegistroAccion::registrar('cambiar_rol', $user->nombre_usuario, "{$antes} → {$user->role}", $user->id);
        if ($antes !== $user->role) {
            AvisosModeracion::rolCambiado($user, $antes, $user->role);
        }

        return back()->with('success', 'Rol actualizado');
    }

    /**
     * Función para bloquear un usuario.
     */
    public function bloquear(Request $request, $id)
    {
        $datos = $request->validate(BloqueoUsuarios::reglas());
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return back()->with('error', 'No puedes bloquear un admin');
        }

        app(BloqueoUsuarios::class)->bloquear($user, (int) ($datos['dias'] ?? 0), $datos['motivo'] ?? null);

        return back()->with('success', BloqueoUsuarios::textoResultado($user->refresh()));
    }

    /**
     * Función para desbloquear un usuario bloqueado tanto por el admin o el gestor
     */
    public function desbloquear($id)
    {
        $user = User::findOrFail($id);

        app(BloqueoUsuarios::class)->desbloquear($user);

        RegistroAccion::registrar('desbloquear', $user->nombre_usuario, null, $user->id);
        AvisosModeracion::cuentaReactivada($user);

        return back()->with('success', 'Usuario desbloqueado');
    }

    /**
     * Función para eliminar un usuario si eres administrador solamente.
     */
    public function eliminar($id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return back()->with('error', 'No puedes eliminar un admin');
        }

        $nombre = $user->nombre_usuario;
        $user->delete();

        RegistroAccion::registrar('eliminar_usuario', $nombre);

        return back()->with('success', 'Usuario eliminado');
    }

    /**
     * Función para exportar datos a la data-table para poder listar los usuarios y sus datos para que el administrador
     * pueda consultarlos.
     */
    public function indexDataTable()
    {
        $usuarios = User::latest()->get();
        return view('admin.data-table-usuarios', compact('usuarios'));
    }
}