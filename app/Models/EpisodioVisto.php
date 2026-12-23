<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EpisodioVisto extends Model
{
    protected $table = 'episodios_vistos';

    protected $fillable = ['user_id', 'serie_id', 'temporada', 'episodio'];

    public function serie()
    {
        return $this->belongsTo(Serie::class);
    }
}
