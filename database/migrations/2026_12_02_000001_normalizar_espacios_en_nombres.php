<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Limpia los espacios repetidos que ya se habían guardado en nombres y
 * direcciones (desde ahora los quita el middleware NormalizarEspacios).
 */
return new class extends Migration
{
    private const COLUMNAS = [
        'estudiantes' => ['nombre', 'apellido', 'direccion'],
        'tutores'     => ['nombre_completo', 'relacion', 'cedula', 'ocupacion', 'direccion'],
        'familiares'  => ['nombre_completo', 'cedula', 'ocupacion', 'direccion'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNAS as $tabla => $columnas) {
            DB::table($tabla)->orderBy('id')->select(array_merge(['id'], $columnas))
                ->chunkById(200, function ($filas) use ($tabla, $columnas) {
                    foreach ($filas as $fila) {
                        $cambios = [];
                        foreach ($columnas as $columna) {
                            $valor = $fila->$columna;
                            if (!is_string($valor)) {
                                continue;
                            }
                            $limpio = trim(preg_replace('/\h+/u', ' ', $valor) ?? $valor);
                            if ($limpio !== $valor) {
                                $cambios[$columna] = $limpio;
                            }
                        }
                        if ($cambios) {
                            DB::table($tabla)->where('id', $fila->id)->update($cambios);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        // No se pueden recuperar los espacios de más (y no hace falta).
    }
};
