<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Voto "útil" a una reseña. Una sola tabla para los tres tipos de contenido.
        Schema::create('votos_resenas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tipo', 20); // pelicula | serie | videojuego
            $table->unsignedBigInteger('resena_id');
            $table->timestamps();

            $table->unique(['user_id', 'tipo', 'resena_id']);
            $table->index(['tipo', 'resena_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votos_resenas');
    }
};
