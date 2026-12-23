<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Denuncia de un usuario a una reseña publicada (de película, serie o videojuego). */
class DenunciaResena extends Model
{
    protected $table = 'denuncias_resenas';

    protected $fillable = ['user_id', 'tipo', 'resena_id', 'motivo', 'comentario', 'estado'];

    public const MOTIVOS = [
        'spam' => 'Spam o publicidad',
        'ofensivo' => 'Contenido ofensivo',
        'spoiler' => 'Spoiler sin marcar',
        'otro' => 'Otro motivo',
    ];

    public const MODELOS = [
        'pelicula' => [ResenaPelicula::class, 'pelicula', 'titulo', 'peliculas', 'Película', 'fas fa-film'],
        'serie' => [ResenaSerie::class, 'serie', 'titulo', 'series', 'Serie', 'fas fa-video'],
        'videojuego' => [ResenaVideojuego::class, 'videojuego', 'nombre', 'videojuegos', 'Videojuego', 'fas fa-gamepad'],
    ];

    public function denunciante()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function pendientes()
    {
        return static::where('estado', 'pendiente');
    }
}
