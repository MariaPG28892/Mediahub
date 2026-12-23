<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listas', function (Blueprint $table) {
            // Privada por defecto: solo quien la crea decide si sus seguidores pueden verla.
            $table->boolean('publica')->default(false)->after('tipo');
        });
    }

    public function down(): void
    {
        Schema::table('listas', function (Blueprint $table) {
            $table->dropColumn('publica');
        });
    }
};
