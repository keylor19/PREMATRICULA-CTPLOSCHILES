<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Cantidad de hijos: se pide en Nocturna cuando el estudiante es mayor de edad. */
    public function up(): void
    {
        Schema::table('estudiantes', function (Blueprint $table) {
            $table->unsignedTinyInteger('cantidad_hijos')->nullable()->after('telefono');
        });
    }

    public function down(): void
    {
        Schema::table('estudiantes', function (Blueprint $table) {
            $table->dropColumn('cantidad_hijos');
        });
    }
};
