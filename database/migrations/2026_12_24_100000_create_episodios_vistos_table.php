<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Episodios que cada usuario ha marcado como vistos. Una fila por episodio visto.
     */
    public function up(): void
    {
        Schema::create('episodios_vistos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('serie_id')->constrained('series')->cascadeOnDelete();
            $table->unsignedSmallInteger('temporada');
            $table->unsignedSmallInteger('episodio');
            $table->timestamps();
            $table->unique(['user_id', 'serie_id', 'temporada', 'episodio'], 'episodio_visto_unico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('episodios_vistos');
    }
};
