<?php

namespace App\Models\Concerns;

use App\Models\DenunciaResena;
use App\Models\VotoResena;

/**
 * Para los modelos de reseña: al borrar una reseña se borran también los votos "útil" que tenía.
 * El tipo de voto (pelicula | serie | videojuego) lo da la constante TIPO_VOTO del modelo.
 */
trait TieneVotosUtil
{
    protected static function bootTieneVotosUtil(): void
    {
        static::deleted(function ($resena) {
            VotoResena::where('tipo', static::TIPO_VOTO)->where('resena_id', $resena->id)->delete();
            DenunciaResena::where('tipo', static::TIPO_VOTO)->where('resena_id', $resena->id)->delete();
        });
    }
}
