<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * De los encargados 2 y 3 solo el nombre es obligatorio en el formulario,
 * pero estas columnas no aceptaban vacío: la matrícula daba error 500 al
 * guardarlos sin correo, cédula, relación o teléfono.
 */
return new class extends Migration
{
    private const COLUMNAS = ['relacion', 'cedula', 'telefono_principal', 'email'];

    public function up(): void
    {
        Schema::table('tutores', function (Blueprint $table) {
            foreach (self::COLUMNAS as $columna) {
                $table->string($columna)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tutores', function (Blueprint $table) {
            foreach (self::COLUMNAS as $columna) {
                $table->string($columna)->nullable(false)->change();
            }
        });
    }
};
