<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bloqueo temporal: si bloqueado_hasta es null el bloqueo es indefinido.
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('bloqueado_hasta')->nullable()->after('bloqueado');
            $table->string('motivo_bloqueo', 200)->nullable()->after('bloqueado_hasta');
        });

        // Para poder sacar el historial de un usuario sin depender del texto del registro.
        Schema::table('registro_acciones', function (Blueprint $table) {
            $table->foreignId('objetivo_user_id')->nullable()->after('objetivo')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('registro_acciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('objetivo_user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bloqueado_hasta', 'motivo_bloqueo']);
        });
    }
};
