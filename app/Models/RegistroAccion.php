<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistroAccion extends Model
{
    protected $table = 'registro_acciones';

    protected $fillable = ['user_id', 'actor', 'accion', 'objetivo', 'detalle'];

    public const ACCIONES = [
        'bloquear' => ['Bloqueó a un usuario', 'fas fa-ban'],
        'desbloquear' => ['Desbloqueó a un usuario', 'fas fa-unlock'],
        'cambiar_rol' => ['Cambió el rol', 'fas fa-user-tag'],
        'eliminar_usuario' => ['Eliminó a un usuario', 'fas fa-user-times'],
        'aprobar_resena' => ['Aprobó reseñas', 'fas fa-check'],
        'eliminar_resena' => ['Eliminó reseñas', 'fas fa-trash'],
        'descartar_denuncia' => ['Descartó denuncias', 'fas fa-flag'],
    ];

    public static function registrar(string $accion, ?string $objetivo = null, ?string $detalle = null): void
    {
        $user = auth()->user();

        static::create([
            'user_id' => $user?->id,
            'actor' => $user?->nombre_usuario ?? $user?->name ?? 'Sistema',
            'accion' => $accion,
            'objetivo' => $objetivo,
            'detalle' => $detalle,
        ]);
    }
}
