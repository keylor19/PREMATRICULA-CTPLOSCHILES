<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permiso aparte (no un rol) para llenar formularios de beca: el admin
     * se lo asigna a ciertos usuarios desde /admin/docentes, porque buscar
     * por cédula da acceso a los datos de cualquier estudiante del colegio.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('acceso_becas')->default(false)->after('rol');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('acceso_becas');
        });
    }
};
