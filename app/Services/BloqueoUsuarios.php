<?php

namespace App\Services;

use App\Models\RegistroAccion;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Bloqueo de cuentas, indefinido o temporal. Lo usan el panel de admin y el de gestor.
 */
class BloqueoUsuarios
{
    /** Duraciones que se pueden elegir (días). 0 = indefinido. */
    public const DURACIONES = [
        1 => '1 día',
        3 => '3 días',
        7 => '7 días',
        30 => '30 días',
        0 => 'Hasta que lo desbloquee',
    ];

    /** Reglas de validación del formulario de bloqueo. */
    public static function reglas(): array
    {
        return [
            'dias' => ['nullable', 'integer', 'in:' . implode(',', array_keys(self::DURACIONES))],
            'motivo' => ['nullable', 'string', 'max:200'],
        ];
    }

    public static function textoResultado(User $user): string
    {
        return $user->bloqueado_hasta
            ? 'Usuario bloqueado hasta el ' . $user->bloqueado_hasta->timezone('Europe/Madrid')->format('d/m/Y H:i')
            : 'Usuario bloqueado';
    }

    public function bloquear(User $user, int $dias = 0, ?string $motivo = null): void
    {
        $dias = max(0, $dias);
        $motivo = $motivo !== null ? trim($motivo) : null;

        $user->forceFill([
            'bloqueado' => true,
            'bloqueado_hasta' => $dias > 0 ? now()->addDays($dias) : null,
            'motivo_bloqueo' => $motivo !== '' ? $motivo : null,
        ])->save();

        $detalle = ($dias > 0 ? "{$dias} " . ($dias === 1 ? 'día' : 'días') : 'indefinido')
            . ($user->motivo_bloqueo ? " · {$user->motivo_bloqueo}" : '');

        RegistroAccion::registrar('bloquear', $user->nombre_usuario, $detalle, $user->id);
    }

    public function desbloquear(User $user): void
    {
        $user->forceFill(['bloqueado' => false, 'bloqueado_hasta' => null, 'motivo_bloqueo' => null])->save();
    }

    /**
     * Desbloquea las cuentas cuyo bloqueo temporal ya ha terminado y les avisa.
     * Se llama desde el comando programado y, como red de seguridad, al entrar al panel y al iniciar sesión.
     */
    public function liberarCaducados(): int
    {
        $caducados = User::where('bloqueado', true)->whereNotNull('bloqueado_hasta')->where('bloqueado_hasta', '<=', now())->get();

        foreach ($caducados as $user) {
            $this->desbloquear($user);
            RegistroAccion::registrar('desbloqueo_automatico', $user->nombre_usuario, 'Bloqueo temporal terminado', $user->id, 'Sistema');
            AvisosModeracion::cuentaReactivada($user);
        }

        return $caducados->count();
    }

    /** Como liberarCaducados() pero a lo sumo una vez por minuto (para llamarlo en peticiones normales). */
    public function liberarCaducadosSiToca(): void
    {
        rescue(function () {
            if (Cache::add('bloqueos_caducados_revisados', 1, 60)) {
                $this->liberarCaducados();
            }
        }, null, false);
    }

    /** Texto para enseñar al usuario bloqueado. */
    public static function mensaje(User $user): string
    {
        $texto = 'Tu cuenta ha sido bloqueada por un administrador';
        $texto .= $user->bloqueado_hasta
            ? ' hasta el ' . $user->bloqueado_hasta->timezone('Europe/Madrid')->format('d/m/Y H:i')
            : '';
        $texto .= $user->motivo_bloqueo ? ". Motivo: {$user->motivo_bloqueo}" : '';

        return $texto . '.';
    }
}
