<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Voto "útil" de un usuario a una reseña (de película, serie o videojuego). */
class VotoResena extends Model
{
    protected $table = 'votos_resenas';

    protected $fillable = ['user_id', 'tipo', 'resena_id'];
}
