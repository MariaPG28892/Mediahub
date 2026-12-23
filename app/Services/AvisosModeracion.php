<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AvisoModeracion;
use Illuminate\Support\Collection;

/**
 * Avisos a los usuarios cuando el equipo de moderación actúa sobre algo suyo.
 * Un fallo al avisar (p. ej. la tabla aún no existe) nunca debe romper la acción de moderación.
 */
class AvisosModeracion
{
    private const TIPOS = [
        'pelicula' => ['película', 'index_resena', 'titulo'],
        'serie' => ['serie', 'index_resena_serie', 'titulo'],
        'videojuego' => ['videojuego', 'index_videojuegos_resena', 'nombre'],
    ];

    /** La reseña pasa a estar publicada. */
    public static function resenaAprobada($resena, string $tipo): void
    {
        [$nombre, $ruta] = self::datosTipo($tipo);
        self::enviar($resena->usuario, 'fas fa-check-circle', 'Reseña aprobada',
            'Tu reseña de ' . self::titulo($resena, $tipo) . " ya está publicada.", route($ruta), 'ok');
    }

    /** La reseña se ha eliminado. $motivo es opcional (p. ej. el de las denuncias). */
    public static function resenaEliminada($resena, string $tipo, ?string $motivo = null): void
    {
        [$nombre] = self::datosTipo($tipo);
        $texto = 'Hemos eliminado tu reseña de ' . self::titulo($resena, $tipo) . ' porque no cumple las normas de la comunidad.';
        if ($motivo) {
            $texto .= " Motivo: {$motivo}.";
        }
        self::enviar($resena->usuario, 'fas fa-trash-alt', 'Reseña eliminada', $texto, null, 'alerta');
    }

    public static function rolCambiado(User $usuario, string $antes, string $ahora): void
    {
        $nombres = ['usuario' => 'usuario', 'gestor' => 'gestor', 'admin' => 'administrador'];
        $texto = 'Tu rol ha cambiado de ' . ($nombres[$antes] ?? $antes) . ' a ' . ($nombres[$ahora] ?? $ahora) . '.';
        if (in_array($ahora, ['gestor', 'admin'], true)) {
            $texto .= ' Ya puedes acceder al panel de gestión desde el menú.';
        }
        self::enviar($usuario, 'fas fa-user-tag', 'Cambio de rol', $texto, null, 'info');
    }

    public static function cuentaReactivada(User $usuario): void
    {
        self::enviar($usuario, 'fas fa-unlock', 'Cuenta reactivada', 'Tu cuenta vuelve a estar activa. Gracias por respetar las normas.', null, 'ok');
    }

    /**
     * Respuesta a quienes denunciaron una reseña.
     *
     * @param  Collection<int, User>  $denunciantes
     */
    public static function denunciaRevisada(Collection $denunciantes, string $titulo, bool $fundada): void
    {
        $texto = $fundada
            ? "Hemos revisado tu denuncia sobre una reseña de {$titulo} y la hemos eliminado. Gracias por avisar."
            : "Hemos revisado tu denuncia sobre una reseña de {$titulo} y no incumple las normas, así que sigue publicada.";
        foreach ($denunciantes->unique('id') as $u) {
            self::enviar($u, 'fas fa-flag', 'Denuncia revisada', $texto, null, $fundada ? 'ok' : 'info');
        }
    }

    public static function titulo($resena, string $tipo): string
    {
        [$nombre, , $campo] = self::datosTipo($tipo);
        $clave = self::clave($tipo);
        $titulo = $resena->{$clave}?->{$campo};

        return $titulo ? "«{$titulo}»" : "un(a) {$nombre}";
    }

    private static function clave(string $tipo): string
    {
        return rtrim($tipo, 's') === 'videojuego' ? 'videojuego' : rtrim($tipo, 's');
    }

    private static function datosTipo(string $tipo): array
    {
        return self::TIPOS[self::clave($tipo)] ?? ['reseña', 'perfil_usuario', 'titulo'];
    }

    private static function enviar(?User $usuario, string $icono, string $titulo, string $texto, ?string $url, string $tono): void
    {
        if (! $usuario) {
            return;
        }

        try {
            $usuario->notify(new AvisoModeracion($icono, $titulo, $texto, $url, $tono));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
