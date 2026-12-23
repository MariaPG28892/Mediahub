<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class RegistroAccion extends Model
{
    protected $table = 'registro_acciones';

    private static ?bool $tieneObjetivoUser = null;

    protected $fillable = ['user_id', 'actor', 'accion', 'objetivo', 'objetivo_user_id', 'detalle'];

    public const ACCIONES = [
        'bloquear' => ['Bloqueó a un usuario', 'fas fa-ban'],
        'desbloquear' => ['Desbloqueó a un usuario', 'fas fa-unlock'],
        'cambiar_rol' => ['Cambió el rol', 'fas fa-user-tag'],
        'eliminar_usuario' => ['Eliminó a un usuario', 'fas fa-user-times'],
        'aprobar_resena' => ['Aprobó reseñas', 'fas fa-check'],
        'eliminar_resena' => ['Eliminó reseñas', 'fas fa-trash'],
        'descartar_denuncia' => ['Descartó denuncias', 'fas fa-flag'],
        'desbloqueo_automatico' => ['Bloqueo temporal terminado', 'fas fa-hourglass-end'],
        'palabra_prohibida' => ['Cambió las palabras prohibidas', 'fas fa-comment-slash'],
    ];

    public function objetivoUsuario()
    {
        return $this->belongsTo(User::class, 'objetivo_user_id');
    }

    /**
     * Anota una acción del equipo. $objetivoUserId es el usuario afectado (para su historial).
     * $actor solo hace falta cuando no hay nadie con sesión (acciones automáticas).
     */
    public static function registrar(string $accion, ?string $objetivo = null, ?string $detalle = null, ?int $objetivoUserId = null, ?string $actor = null): void
    {
        $user = auth()->user();

        $datos = [
            'user_id' => $user?->id,
            'actor' => $actor ?? $user?->nombre_usuario ?? $user?->name ?? 'Sistema',
            'accion' => $accion,
            'objetivo' => $objetivo,
            'detalle' => $detalle,
        ];

        // Hasta que se ejecute la migración la columna no existe: no debe romper la moderación.
        if (static::$tieneObjetivoUser ??= Schema::hasColumn('registro_acciones', 'objetivo_user_id')) {
            $datos['objetivo_user_id'] = $objetivoUserId;
        }

        static::create($datos);
    }
}
