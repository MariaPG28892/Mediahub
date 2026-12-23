<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Frase corta del perfil (se muestra bajo el nombre, aparte de la biografía).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('frase', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('frase');
        });
    }
};
