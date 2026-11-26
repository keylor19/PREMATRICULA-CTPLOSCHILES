<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Niveles de especialidad técnica (10°, 11° y 12° de Diurna): se
     * matriculan por carrera técnica con cupo por carrera, sin secciones.
     * Las secciones se forman después, cuando la administración arma los
     * grupos, y se asignan desde la edición de cada matrícula.
     */
    public function up(): void
    {
        Schema::table('niveles', function (Blueprint $table) {
            $table->boolean('usa_especialidad')->default(false)->after('seccion_fin');
        });

        $diurna = DB::table('modalidades')->where('nombre', 'Diurna')->value('id');
        if ($diurna) {
            DB::table('niveles')
                ->where('modalidad_id', $diurna)
                ->whereIn('numero', ['10', '11', '12'])
                ->update(['usa_especialidad' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('niveles', function (Blueprint $table) {
            $table->dropColumn('usa_especialidad');
        });
    }
};
