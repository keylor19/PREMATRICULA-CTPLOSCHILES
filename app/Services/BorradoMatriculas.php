<?php

namespace App\Services;

use App\Models\Documento;
use App\Models\Estudiante;
use App\Models\Prematricula;
use App\Models\Tutor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Borra matrículas sin arrastrar datos de otros períodos.
 *
 * El estudiante y sus encargados se reutilizan entre períodos al ratificar,
 * y sus FK borran en cascada: eliminarlos mientras otra matrícula los use
 * borraría también esa matrícula. Por eso solo se eliminan los que quedan
 * huérfanos. Los archivos se borran después de confirmar la transacción.
 */
class BorradoMatriculas
{
    /**
     * @param  iterable<int>  $prematriculaIds
     * @return int cantidad de matrículas borradas
     */
    public static function eliminar(iterable $prematriculaIds): int
    {
        $ids = collect($prematriculaIds)->values();
        if ($ids->isEmpty()) {
            return 0;
        }

        $archivos = [];
        $carpetas = [];

        $borradas = DB::transaction(function () use ($ids, &$archivos, &$carpetas) {
            $prematriculas = Prematricula::whereIn('id', $ids)->get(['id', 'codigo', 'estudiante_id', 'tutor_id']);

            $estudianteIds = $prematriculas->pluck('estudiante_id')->unique();
            $tutorIds = DB::table('prematricula_tutores')->whereIn('prematricula_id', $ids)->pluck('tutor_id')
                ->merge($prematriculas->pluck('tutor_id'))
                ->unique();

            $archivos = Documento::whereIn('prematricula_id', $ids)->whereNotNull('ruta')->pluck('ruta')
                ->merge($prematriculas->map(fn ($p) => 'pdfs/' . $p->codigo . '.pdf'))
                ->all();
            $carpetas = $ids->map(fn ($id) => 'documentos/' . $id)->all();

            // Documentos y pivote de tutores se borran por cascade; las becas
            // conservan su registro con prematricula_id en null.
            $cantidad = Prematricula::whereIn('id', $ids)->delete();

            Estudiante::whereIn('id', $estudianteIds)
                ->whereNotIn('id', Prematricula::select('estudiante_id'))
                ->delete();

            Tutor::whereIn('id', $tutorIds)
                ->whereNotIn('id', Prematricula::select('tutor_id'))
                ->whereNotIn('id', DB::table('prematricula_tutores')->select('tutor_id'))
                ->delete();

            return $cantidad;
        });

        Storage::delete($archivos);
        foreach ($carpetas as $carpeta) {
            Storage::deleteDirectory($carpeta);
        }

        return $borradas;
    }
}
