<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Datos del encargado que piden los formularios de beca y que la
     * matrícula no pregunta. Se llenan la primera vez en el formulario de
     * beca y quedan guardados para las siguientes.
     */
    public function up(): void
    {
        Schema::table('tutores', function (Blueprint $table) {
            $table->string('genero')->nullable()->after('cedula');
            $table->string('nacionalidad')->nullable()->after('genero');
            $table->date('fecha_nacimiento')->nullable()->after('nacionalidad');
        });
    }

    public function down(): void
    {
        Schema::table('tutores', function (Blueprint $table) {
            $table->dropColumn(['genero', 'nacionalidad', 'fecha_nacimiento']);
        });
    }
};
