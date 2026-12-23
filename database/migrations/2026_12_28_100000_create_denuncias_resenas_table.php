<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Denuncia de una reseña publicada. Una sola tabla para los tres tipos de contenido.
        Schema::create('denuncias_resenas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // quien denuncia
            $table->string('tipo', 20); // pelicula | serie | videojuego
            $table->unsignedBigInteger('resena_id');
            $table->string('motivo', 20); // spam | ofensivo | spoiler | otro
            $table->string('comentario', 300)->nullable();
            $table->string('estado', 20)->default('pendiente'); // pendiente | descartada
            $table->timestamps();

            $table->unique(['user_id', 'tipo', 'resena_id']);
            $table->index(['estado', 'tipo', 'resena_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('denuncias_resenas');
    }
};
