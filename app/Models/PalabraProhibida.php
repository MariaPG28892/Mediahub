<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PalabraProhibida extends Model
{
    protected $table = 'palabras_prohibidas';

    protected $fillable = ['palabra'];

    protected static function booted(): void
    {
        $olvidar = fn () => Cache::forget('palabras_prohibidas');
        static::saved($olvidar);
        static::deleted($olvidar);
    }

    /** Pasa a minúsculas y sin acentos, para comparar sin que importen mayúsculas ni tildes. */
    public static function normalizar(string $texto): string
    {
        return Str::lower(Str::ascii($texto));
    }

    /** Lista de palabras (normalizadas) guardada en caché un rato. */
    public static function lista(): array
    {
        return rescue(fn () => Cache::remember('palabras_prohibidas', 300, fn () => static::pluck('palabra')->map(fn ($p) => static::normalizar($p))->all()), [], false);
    }

    /**
     * Devuelve las palabras prohibidas que aparecen en el texto (como palabra completa).
     * "caca" no salta por "cacatúa", pero sí por "Caca!" o "CACA".
     */
    public static function encontradas(string $texto): array
    {
        $limpio = static::normalizar($texto);
        $halladas = [];

        foreach (static::lista() as $palabra) {
            if ($palabra !== '' && preg_match('/(?<![a-z0-9])' . preg_quote($palabra, '/') . '(?![a-z0-9])/u', $limpio)) {
                $halladas[] = $palabra;
            }
        }

        return $halladas;
    }
}
