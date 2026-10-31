<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Nivel;
use App\Models\Periodo;
use App\Services\BorradoMatriculas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PeriodoController extends Controller
{
    public function index()
    {
        $periodos = Periodo::withCount('prematriculas')->latest()->get();
        $periodoActivo = Periodo::activo();
        return view('admin.periodos.index', compact('periodos', 'periodoActivo'));
    }

    public function store(Request $request)
    {
        $validado = $request->validate([
            'anio'         => 'required|integer|min:2024|max:2100',
            'nombre'       => 'required|string|max:100',
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after:fecha_inicio',
        ]);

        Periodo::create([
            'anio'         => $validado['anio'],
            'nombre'       => $validado['nombre'],
            'fecha_inicio' => $validado['fecha_inicio'],
            'fecha_fin'    => $validado['fecha_fin'],
            'activo'       => false,
        ]);

        return back()->with('success', 'Período creado correctamente.');
    }

    public function activar(Periodo $periodo)
    {
        // Desactivar todos los períodos primero
        Periodo::where('activo', true)->update(['activo' => false]);

        // Activar el seleccionado
        $periodo->update(['activo' => true]);

        return back()->with('success', "Período \"{$periodo->nombre}\" activado. Solo este período recibirá prematrículas.");
    }

    /**
     * Reabre un período vencido (o cualquier período) extendiendo su fecha de cierre.
     * A diferencia de activar(), esto sí permite que vuelva a recibir prematrículas
     * aunque su fecha_fin original ya haya pasado.
     */
    public function reabrir(Request $request, Periodo $periodo)
    {
        $validado = $request->validate([
            'nueva_fecha_fin' => 'required|date|after:today',
        ]);

        // Desactivar todos los períodos primero (solo puede haber uno activo a la vez)
        Periodo::where('activo', true)->update(['activo' => false]);

        $periodo->update([
            'fecha_fin' => $validado['nueva_fecha_fin'],
            'activo'    => true,
        ]);

        return back()->with('success', "Período \"{$periodo->nombre}\" reabierto hasta el " . $periodo->fecha_fin->format('d/m/Y') . ".");
    }

    public function cerrar(Periodo $periodo)
    {
        $periodo->update(['activo' => false]);
        return back()->with('success', "Período \"{$periodo->nombre}\" cerrado.");
    }

    /**
     * Elimina un período completo con todas sus matrículas, documentos y
     * solicitudes de beca. Solo el superadmin (middleware en la ruta), con
     * el período cerrado y escribiendo su nombre exacto para confirmar.
     */
    public function destroy(Request $request, Periodo $periodo)
    {
        if ($periodo->activo) {
            return back()->with('error', "Cerrá el período \"{$periodo->nombre}\" antes de eliminarlo.");
        }

        if (trim((string) $request->input('confirmacion')) !== $periodo->nombre) {
            return back()->with('error', "Para eliminar el período tenés que escribir su nombre exacto: \"{$periodo->nombre}\".");
        }

        $nombre = $periodo->nombre;

        // Estudiantes y encargados que también estén en otros períodos se conservan.
        $borradas = BorradoMatriculas::eliminar($periodo->prematriculas()->pluck('id'));

        DB::transaction(function () use ($periodo) {
            // Los niveles son configuración compartida: se desligan, no se borran.
            Nivel::where('periodo_id', $periodo->id)->update(['periodo_id' => null]);
            // Las solicitudes de beca del período se borran en cascada.
            $periodo->delete();
        });

        return back()->with('success', "Período \"{$nombre}\" eliminado junto con sus {$borradas} matrícula(s) y sus solicitudes de beca.");
    }
}