<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Nivel;
use App\Models\Seccion;
use App\Models\SeccionTaller;
use App\Models\Carrera;
use App\Models\Modalidad;
use App\Models\Prematricula;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConfiguracionController extends Controller
{
    public function index()
    {
        $modalidades = Modalidad::where('activa', true)->get();
        $modalidadId = request('modalidad_id', $modalidades->first()?->id);
        $modalidadActual = $modalidades->firstWhere('id', $modalidadId);

        $niveles = Nivel::with([
            'secciones.talleres',
            'carreras',
        ])->where('modalidad_id', $modalidadId)
          ->get();

        return view('admin.configuracion.index', compact('modalidades', 'modalidadActual', 'niveles', 'modalidadId'));
    }

    public function guardarNivel(Request $request)
    {
        $validado = $request->validate([
            'modalidad_id'     => 'required|exists:modalidades,id',
            'numero'           => 'required|string|max:20',
            'nombre'           => 'required|string|max:100',
            'usa_especialidad' => 'nullable|boolean',
            'seccion_inicio'   => 'nullable|integer|min:1',
            'seccion_fin'      => 'nullable|integer|min:1|gte:seccion_inicio',
        ]);

        $modalidad = Modalidad::findOrFail($validado['modalidad_id']);

        // Solo Diurna tiene niveles de especialidad técnica (10°-12°): se
        // matriculan por carrera, sin secciones hasta que se formen los grupos.
        $usaEspecialidad = $modalidad->nombre === 'Diurna' && $request->boolean('usa_especialidad');

        $nivel = Nivel::updateOrCreate(
            [
                'modalidad_id' => $validado['modalidad_id'],
                'numero'       => $validado['numero'],
            ],
            [
                'nombre'           => $validado['nombre'],
                'usa_especialidad' => $usaEspecialidad,
                'seccion_inicio'   => $validado['seccion_inicio'] ?? 1,
                'seccion_fin'      => $validado['seccion_fin'] ?? 1,
                'activo'           => true,
            ]
        );

        // Diurna y Plan Nacional generan sus secciones al guardar; los niveles
        // de especialidad las forman después, desde su propio formulario.
        if (in_array($modalidad->nombre, ['Diurna', 'Plan Nacional'])
            && !$usaEspecialidad
            && !empty($validado['seccion_inicio']) && !empty($validado['seccion_fin'])) {
            $nivel->generarSecciones();
        }

        return back()->with('success', "Nivel {$nivel->nombre} configurado correctamente.");
    }

    /**
     * Secciones de un nivel de especialidad técnica: se crean cuando la
     * administración ya formó los grupos. Sin rango, se quitan las secciones
     * (las que tengan matrículas asignadas quedan desactivadas).
     */
    public function seccionesEspecialidad(Request $request, Nivel $nivel)
    {
        abort_unless($nivel->usa_especialidad, 404);

        if ($request->boolean('quitar')) {
            $desactivadas = $nivel->quitarSecciones();
            return back()->with('success', $desactivadas > 0
                ? "Secciones de {$nivel->nombre} quitadas. {$desactivadas} quedaron desactivadas porque ya tienen estudiantes asignados."
                : "Secciones de {$nivel->nombre} quitadas.");
        }

        $validado = $request->validate([
            'seccion_inicio' => 'required|integer|min:1',
            'seccion_fin'    => 'required|integer|min:1|gte:seccion_inicio',
        ]);

        $nivel->update($validado);
        $nivel->generarSecciones();

        return back()->with('success', "Secciones de {$nivel->nombre} listas: {$nivel->numero}-{$validado['seccion_inicio']} a {$nivel->numero}-{$validado['seccion_fin']}. Asigná a cada estudiante su sección desde \"Editar\" en Matrículas.");
    }

    // ===== MÉTODOS PARA DIURNA (secciones y talleres) =====

    public function guardarTallerSeccion(Request $request)
    {
        $validado = $request->validate([
            'seccion_id'  => 'required|exists:secciones,id',
            'grupo'       => 'required|in:A,B',
            'nombre'      => 'required|string|max:100',
            'capacidad'   => 'required|integer|min:1|max:100',
            'descripcion' => 'nullable|string|max:300',
        ]);

        SeccionTaller::updateOrCreate(
            ['seccion_id' => $validado['seccion_id'], 'grupo' => $validado['grupo']],
            ['nombre' => $validado['nombre'], 'capacidad' => $validado['capacidad'], 'descripcion' => $validado['descripcion'] ?? null]
        );

        return back()->with('success', 'Taller guardado correctamente.');
    }

    public function actualizarCapacidad(Request $request, SeccionTaller $seccionTaller)
    {
        $validado = $request->validate([
            'capacidad' => 'required|integer|min:1|max:500',
        ]);

        $seccionTaller->update(['capacidad' => $validado['capacidad']]);
        return back()->with('success', "Capacidad actualizada a {$validado['capacidad']} cupos.");
    }

    public function toggleSeccion(Seccion $seccion)
    {
        $seccion->update(['activa' => !$seccion->activa]);
        $estado = $seccion->activa ? 'activada' : 'desactivada';
        return back()->with('success', "Sección {$seccion->nombre} {$estado}.");
    }

    public function toggleTallerSeccion(SeccionTaller $seccionTaller)
    {
        $seccionTaller->update(['activo' => !$seccionTaller->activo]);
        $estado = $seccionTaller->activo ? 'activado' : 'desactivado';
        return back()->with('success', "Taller {$seccionTaller->nombre} {$estado}.");
    }

    public function eliminarTallerSeccion(SeccionTaller $seccionTaller)
    {
        // Solo se bloquea si lo usa una matrícula del período activo; esas
        // quedarían sin taller. Para dejar de ofrecerlo, desactivarlo.
        if ($seccionTaller->usadoEnPeriodoActivo()) {
            return back()->with('error', "No se puede eliminar el taller {$seccionTaller->nombre}: tiene matrículas en el período activo. Desactívelo para que no se siga ofreciendo.");
        }

        DB::transaction(function () use ($seccionTaller) {
            // Matrículas de años anteriores que lo eligieron como 2ª-4ª opción:
            // se les quita la referencia (la FK impedía el borrado). Las que lo
            // tenían asignado conservan su sección y grupo.
            foreach (['taller_segunda_opcion_id', 'taller_tercera_opcion_id', 'taller_cuarta_opcion_id'] as $campo) {
                Prematricula::where($campo, $seccionTaller->id)->update([$campo => null]);
            }
            $seccionTaller->delete();
        });

        return back()->with('success', 'Taller eliminado.');
    }

    // ===== MÉTODOS PARA NOCTURNA (carreras técnicas) =====

    public function guardarCarrera(Request $request)
    {
        $validado = $request->validate([
            'nivel_id'    => 'required|exists:niveles,id',
            'nombre'      => 'required|string|max:100',
            'capacidad'   => 'required|integer|min:1|max:500',
        ]);

        Carrera::create([
            'modalidad_id' => Nivel::find($validado['nivel_id'])->modalidad_id,
            'nivel_id'     => $validado['nivel_id'],
            'nombre'       => $validado['nombre'],
            'capacidad'    => $validado['capacidad'],
            'activa'       => true,
        ]);

        return back()->with('success', "Carrera \"{$validado['nombre']}\" agregada correctamente.");
    }

    public function actualizarCapacidadCarrera(Request $request, Carrera $carrera)
    {
        $validado = $request->validate([
            'capacidad' => 'required|integer|min:1|max:500',
        ]);

        $carrera->update(['capacidad' => $validado['capacidad']]);
        return back()->with('success', "Capacidad de {$carrera->nombre} actualizada a {$validado['capacidad']} cupos.");
    }

    public function toggleCarrera(Carrera $carrera)
    {
        $carrera->update(['activa' => !$carrera->activa]);
        $estado = $carrera->activa ? 'activada' : 'desactivada';
        return back()->with('success', "Carrera {$carrera->nombre} {$estado}.");
    }

    public function eliminarCarrera(Carrera $carrera)
    {
        if ($carrera->usadaEnPeriodoActivo()) {
            return back()->with('error', "No se puede eliminar la carrera {$carrera->nombre}: tiene matrículas en el período activo. Desactívela para que no se siga ofreciendo.");
        }

        DB::transaction(function () use ($carrera) {
            // Matrículas de años anteriores: quedan sin carrera (se muestran
            // como "—") en vez de impedir el borrado por la FK.
            foreach (['carrera_id', 'carrera_segunda_opcion_id', 'carrera_tercera_opcion_id', 'carrera_cuarta_opcion_id'] as $campo) {
                Prematricula::where($campo, $carrera->id)->update([$campo => null]);
            }
            $carrera->delete();
        });

        return back()->with('success', 'Carrera eliminada.');
    }
}