<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_beca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->onDelete('cascade');
            $table->foreignId('periodo_id')->constrained('periodos')->onDelete('cascade');
            $table->foreignId('prematricula_id')->nullable()->constrained('prematriculas')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('tipo', ['transporte', 'comedor']);
            $table->boolean('ratificacion')->default(false);
            // Solo lo propio de cada formulario (distancia, medio de transporte,
            // ingreso familiar, becas...). Lo que ya viene de la matrícula se
            // lee de estudiante/tutor/prematrícula al generar el PDF.
            $table->json('datos');
            $table->timestamps();

            // Una sola solicitud por estudiante, tipo de beca y período.
            $table->unique(['estudiante_id', 'periodo_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_beca');
    }
};
