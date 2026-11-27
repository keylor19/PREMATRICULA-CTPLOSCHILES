<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega el rol "auxiliar" (auxiliar administrativa): puede matricular
     * en cualquier modalidad y ver/editar/exportar todas las matrículas,
     * sin acceso a configuración, períodos, modalidades ni usuarios.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN rol ENUM('docente', 'auxiliar', 'admin', 'superadmin') NOT NULL DEFAULT 'docente'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('rol', ['docente', 'auxiliar', 'admin', 'superadmin'])->default('docente')->change();
            });
        }
    }

    public function down(): void
    {
        DB::table('users')->where('rol', 'auxiliar')->update(['rol' => 'docente']);

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN rol ENUM('docente', 'admin', 'superadmin') NOT NULL DEFAULT 'docente'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('rol', ['docente', 'admin', 'superadmin'])->default('docente')->change();
            });
        }
    }
};
