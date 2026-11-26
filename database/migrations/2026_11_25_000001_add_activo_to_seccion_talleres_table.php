<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permite desactivar un taller (deja de ofrecerse en la matrícula) sin
     * borrarlo, igual que ya se hacía con secciones y carreras.
     */
    public function up(): void
    {
        Schema::table('seccion_talleres', function (Blueprint $table) {
            $table->boolean('activo')->default(true)->after('capacidad');
        });
    }

    public function down(): void
    {
        Schema::table('seccion_talleres', function (Blueprint $table) {
            $table->dropColumn('activo');
        });
    }
};
