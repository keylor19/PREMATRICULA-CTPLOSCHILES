<?php

namespace App\Http\Controllers\Becas;

use App\Exports\BecasExport;
use App\Http\Controllers\Controller;
use App\Models\Estudiante;
use App\Models\Modalidad;
use App\Models\Periodo;
use App\Models\Prematricula;
use App\Models\SolicitudBeca;
use App\Models\Tutor;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Formularios de beca de Transporte (TE-01) y Comedor. Todo lo que ya se
 * guardó en la matrícula se carga solo a partir de la cédula; el usuario
 * únicamente llena lo propio de cada formulario y los datos personales
 * que la matrícula no pregunta (o que quedaron en blanco).
 */
class BecaController extends Controller
{
    /**
     * Datos del TE-01 que son de cada año: al ratificar no se copian de la
     * solicitud del período anterior.
     */
    private const POR_PERIODO = [
        'fecha_solicitud', 'recibido_fecha', 'recibido_nombre',
        'revision_resultado', 'revision_fecha', 'observaciones',
    ];

    public function index(Request $request)
    {
        $periodo = Periodo::activo();
        $modalidades = Modalidad::where('activa', true)->orderBy('id')->get();
        $tipo = in_array($request->query('tipo'), array_keys(SolicitudBeca::TIPOS), true)
            ? $request->query('tipo')
            : null;

        $solicitudes = $periodo
            ? SolicitudBeca::where('periodo_id', $periodo->id)
                ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
                ->with(['estudiante', 'prematricula.nivel', 'prematricula.seccion', 'user'])
                ->latest()
                ->get()
            : collect();

        return view('becas.index', compact('periodo', 'solicitudes', 'tipo', 'modalidades'));
    }

    /**
     * Excel con la lista de becas del período activo: por modalidad (o
     * todas) y tipo (o ambos, una hoja cada uno).
     */
    public function exportarExcel(Request $request)
    {
        $validado = $request->validate([
            'modalidad_id' => 'nullable|exists:modalidades,id',
            'tipo'         => ['nullable', Rule::in(array_keys(SolicitudBeca::TIPOS))],
        ]);

        $periodo = Periodo::activo();
        if (!$periodo) {
            return back()->with('error', 'No hay un período de matrícula activo.');
        }

        $modalidad = isset($validado['modalidad_id']) ? Modalidad::find($validado['modalidad_id']) : null;
        $tipo = $validado['tipo'] ?? null;

        $hay = SolicitudBeca::where('periodo_id', $periodo->id)
            ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
            ->when($modalidad, fn ($q) => $q->whereHas('prematricula', fn ($p) => $p->where('modalidad_id', $modalidad->id)))
            ->exists();

        if (!$hay) {
            return back()->with('error', 'No hay solicitudes de ' . ($tipo ?? 'beca') . ' para ' . ($modalidad?->nombre ?? 'ninguna modalidad') . " en {$periodo->nombre}.");
        }

        $nombre = 'Becas-' . ($tipo ?? 'transporte-y-comedor') . '-' . str($modalidad?->nombre ?? 'todas')->slug()
            . '-' . str($periodo->nombre)->slug() . '.xlsx';

        return Excel::download(new BecasExport($periodo->id, $modalidad?->id, $tipo), $nombre);
    }

    /**
     * Busca la matrícula del período activo por cédula del estudiante y
     * manda al formulario del tipo de beca elegido.
     */
    public function buscar(Request $request)
    {
        $validado = $request->validate([
            'tipo'   => ['required', Rule::in(array_keys(SolicitudBeca::TIPOS))],
            'cedula' => 'required|string|max:30',
        ]);

        $periodo = Periodo::activo();
        if (!$periodo) {
            return back()->withInput()->withErrors(['cedula' => 'No hay un período de matrícula activo.']);
        }

        $cedula = trim($validado['cedula']);
        $estudiante = Estudiante::where('cedula', $cedula)
            ->orWhere('cedula', preg_replace('/[\s-]/', '', $cedula))
            ->first();

        if (!$estudiante) {
            return back()->withInput()->withErrors(['cedula' => 'No hay ningún estudiante matriculado con esa cédula.']);
        }

        if (!$this->matriculaDelPeriodo($estudiante, $periodo)) {
            return back()->withInput()->withErrors(['cedula' => "El estudiante no tiene matrícula en {$periodo->nombre}."]);
        }

        return redirect()->route('becas.formulario', [$validado['tipo'], $estudiante]);
    }

    public function formulario(string $tipo, Estudiante $estudiante)
    {
        $contexto = $this->contexto($tipo, $estudiante);

        $solicitud = SolicitudBeca::where([
            'estudiante_id' => $estudiante->id,
            'periodo_id'    => $contexto['periodo']->id,
            'tipo'          => $tipo,
        ])->first();

        // Si ya tuvo esta beca el período anterior, se marca como ratificación
        // y se precarga lo que llenó esa vez.
        $anterior = null;
        if (!$solicitud && ($periodoAnterior = Periodo::anterior())) {
            $anterior = SolicitudBeca::where([
                'estudiante_id' => $estudiante->id,
                'periodo_id'    => $periodoAnterior->id,
                'tipo'          => $tipo,
            ])->first();
        }

        $guardados = $solicitud?->datos
            ?? ($anterior ? Arr::except($anterior->datos, self::POR_PERIODO) : []);

        $datos = array_merge(
            $this->nombresIniciales($contexto),
            $this->datosIniciales($tipo, $contexto),
            $this->sinVacios($tipo, $guardados)
        );
        $ratificacion = $solicitud ? $solicitud->ratificacion : (bool) $anterior;

        return view('becas.formulario', array_merge($contexto, compact('tipo', 'solicitud', 'datos', 'ratificacion')));
    }

    public function guardar(Request $request, string $tipo, Estudiante $estudiante)
    {
        $contexto = $this->contexto($tipo, $estudiante);
        $faltantes = $contexto['faltantes'];

        $reglas = [
            'est_genero'           => [Rule::requiredIf(in_array('est_genero', $faltantes)), 'nullable', 'in:Masculino,Femenino'],
            'est_nacionalidad'     => [Rule::requiredIf(in_array('est_nacionalidad', $faltantes)), 'nullable', 'string', 'max:60'],
            'est_telefono'         => [Rule::requiredIf(in_array('est_telefono', $faltantes)), 'nullable', 'string', 'max:20'],
            'tut_genero'           => [Rule::requiredIf(in_array('tut_genero', $faltantes)), 'nullable', 'in:Masculino,Femenino'],
            'tut_nacionalidad'     => [Rule::requiredIf(in_array('tut_nacionalidad', $faltantes)), 'nullable', 'string', 'max:60'],
            'tut_fecha_nacimiento' => [Rule::requiredIf(in_array('tut_fecha_nacimiento', $faltantes)), 'nullable', 'date', 'before:today'],
            'est_primer_apellido'  => 'required|string|max:60',
            'est_segundo_apellido' => 'nullable|string|max:60',
            'est_nombre'           => 'required|string|max:80',
            'enc_primer_apellido'  => 'required|string|max:60',
            'enc_segundo_apellido' => 'nullable|string|max:60',
            'enc_nombre'           => 'required|string|max:80',
        ];

        $campos = [
            'est_primer_apellido', 'est_segundo_apellido', 'est_nombre',
            'enc_primer_apellido', 'enc_segundo_apellido', 'enc_nombre',
        ];

        if ($tipo === 'transporte') {
            $reglas += [
                'fecha_solicitud'      => 'required|date|before_or_equal:today',
                'enc_telefono'         => 'required|string|max:20',
                'enc_correo'           => 'nullable|email|max:120',
                'dir_provincia'        => 'required|string|max:60',
                'dir_canton'           => 'required|string|max:60',
                'dir_distrito'         => 'required|string|max:60',
                'dir_poblado'          => 'required|string|max:100',
                'distancia_km'         => 'required|numeric|min:0|max:500',
                'transporte_publico'   => 'required|in:si,no',
                'otro_centro_cercano'  => 'required|in:si,no',
                'tiene_especialidad'   => 'required|in:si,no',
                'especialidad'         => 'nullable|required_if:tiene_especialidad,si|string|max:120',
                'medios_transporte'    => 'required|array|min:1',
                'medios_transporte.*'  => [Rule::in(array_keys(SolicitudBeca::MEDIOS_TRANSPORTE))],
                'costo_diario'         => 'nullable|numeric|min:0|max:1000000',
                // "Para uso del centro educativo" no se llena aquí: sale en
                // blanco en el impreso y el encargado lo completa a mano.
            ];
        } else {
            $reglas += [
                'integrantes'     => 'required|integer|min:1|max:30',
                'ingreso_mensual' => 'required|numeric|min:0',
                'becas'           => 'nullable|array',
                'becas.*'         => [Rule::in(array_keys(SolicitudBeca::BECAS_COMEDOR))],
                'otra_beca'       => 'nullable|string|max:150',
                'ratificacion'    => 'nullable|boolean',
            ];
        }

        $validado = $request->validate($reglas);

        if ($tipo === 'transporte') {
            $datos = collect($validado)->only(array_merge($campos, [
                'fecha_solicitud', 'enc_telefono', 'enc_correo',
                'dir_provincia', 'dir_canton', 'dir_distrito', 'dir_poblado',
                'distancia_km', 'transporte_publico', 'otro_centro_cercano',
                'tiene_especialidad', 'especialidad',
            ]))->all();

            // "Recibido" del centro educativo: quien la llena y el día en que
            // se hizo la primera vez (al editarla se conserva).
            $previa = SolicitudBeca::where([
                'estudiante_id' => $estudiante->id, 'periodo_id' => $contexto['periodo']->id, 'tipo' => $tipo,
            ])->first();
            $datos['recibido_nombre'] = $previa?->dato('recibido_nombre') ?? Auth::user()?->name;
            $datos['recibido_fecha']  = $previa?->dato('recibido_fecha') ?? today()->toDateString();

            $datos['medios_transporte'] = array_values(array_unique($validado['medios_transporte']));
            $datos['costo_diario'] = $validado['costo_diario'] ?? null;
            if ($datos['tiene_especialidad'] === 'no') {
                $datos['especialidad'] = null;
            }
        } else {
            $datos = collect($validado)->only($campos)->all() + [
                'integrantes'     => (int) $validado['integrantes'],
                'ingreso_mensual' => $validado['ingreso_mensual'],
                'becas'           => array_values($validado['becas'] ?? []),
                'otra_beca'       => $validado['otra_beca'] ?? null,
            ];
        }

        DB::transaction(function () use ($validado, $tipo, $estudiante, $contexto, $datos, $request) {
            $estudiante->update(array_filter([
                'genero'       => $validado['est_genero'] ?? null,
                'nacionalidad' => $validado['est_nacionalidad'] ?? null,
                'telefono'     => $validado['est_telefono'] ?? null,
            ]));

            if ($tutor = $contexto['tutor']) {
                $previos = $contexto['esMayor']
                    ? $estudiante->only(['genero', 'nacionalidad', 'fecha_nacimiento'])
                    : $contexto['encargado'];

                $tutor->update(array_filter([
                    'genero'           => $validado['tut_genero'] ?? $previos['genero'],
                    'nacionalidad'     => $validado['tut_nacionalidad'] ?? $previos['nacionalidad'],
                    'fecha_nacimiento' => $validado['tut_fecha_nacimiento'] ?? $previos['fecha_nacimiento'],
                ]));
            }

            SolicitudBeca::updateOrCreate(
                [
                    'estudiante_id' => $estudiante->id,
                    'periodo_id'    => $contexto['periodo']->id,
                    'tipo'          => $tipo,
                ],
                [
                    'prematricula_id' => $contexto['prematricula']->id,
                    'user_id'         => Auth::id(),
                    'ratificacion'    => $tipo === 'comedor' && $request->boolean('ratificacion'),
                    'datos'           => $datos,
                ]
            );
        });

        $solicitud = SolicitudBeca::where([
            'estudiante_id' => $estudiante->id,
            'periodo_id'    => $contexto['periodo']->id,
            'tipo'          => $tipo,
        ])->first();

        return redirect()->route('becas.index')
            ->with('success', 'Solicitud de ' . SolicitudBeca::TIPOS[$tipo] . " de {$estudiante->nombre} {$estudiante->apellido} guardada.")
            ->with('pdf_solicitud', $solicitud->id);
    }

    public function pdf(SolicitudBeca $solicitud)
    {
        $solicitud->load(['estudiante', 'periodo', 'user']);
        $contexto = $this->contexto($solicitud->tipo, $solicitud->estudiante, $solicitud->periodo, $solicitud->prematricula);

        // Solicitudes viejas pueden no tener los nombres separados ni los
        // campos que agregó el TE-01-2027: se toman de otra solicitud del
        // estudiante o de la matrícula (no se guarda). Lo de uso del centro
        // educativo no se inventa: si no se llenó, sale en blanco.
        $solicitud->datos = array_merge(
            $this->nombresIniciales($contexto),
            $this->datosIniciales($solicitud->tipo, $contexto),
            ['fecha_solicitud' => $solicitud->created_at->toDateString()],
            $this->sinVacios($solicitud->tipo, $solicitud->datos)
        );

        $pdf = Pdf::loadView('pdf.becas.' . $solicitud->tipo, array_merge($contexto, compact('solicitud')))
            ->setPaper('letter', 'portrait');

        $prefijo = $solicitud->tipo === 'transporte' ? 'TE-01' : 'Comedor';

        return $pdf->download("{$prefijo}-{$solicitud->estudiante->cedula}.pdf");
    }

    private function matriculaDelPeriodo(Estudiante $estudiante, Periodo $periodo): ?Prematricula
    {
        return Prematricula::where('estudiante_id', $estudiante->id)
            ->where('periodo_id', $periodo->id)
            ->with(['tutor', 'nivel', 'seccion.talleres', 'carrera', 'modalidad'])
            ->latest()
            ->first();
    }

    /**
     * Todo lo que el formulario muestra ya cargado desde la matrícula, más
     * la lista de campos que hay que pedir porque la matrícula no los tiene.
     */
    private function contexto(string $tipo, Estudiante $estudiante, ?Periodo $periodo = null, ?Prematricula $prematricula = null): array
    {
        $periodo ??= Periodo::activo();
        abort_unless($periodo, 404, 'No hay un período de matrícula activo.');

        $prematricula = $prematricula
            ? $prematricula->load(['tutor', 'nivel', 'seccion.talleres', 'carrera', 'modalidad'])
            : $this->matriculaDelPeriodo($estudiante, $periodo);
        abort_unless($prematricula, 404, 'El estudiante no tiene matrícula en este período.');

        $tutor = $prematricula->tutor;
        $esMayor = $tutor && $tutor->relacion === 'Estudiante mayor de edad';

        [$provincia, $canton, $distrito, $poblado] = array_pad(explode(', ', $estudiante->direccion ?? '', 4), 4, null);

        $encargado = [
            'genero'           => null,
            'nacionalidad'     => null,
            'fecha_nacimiento' => null,
        ];
        if ($esMayor) {
            // El estudiante mayor de edad es su propio encargado.
            $encargado = [
                'genero'           => $estudiante->genero,
                'nacionalidad'     => $estudiante->nacionalidad,
                'fecha_nacimiento' => $estudiante->fecha_nacimiento,
            ];
        } elseif ($tutor) {
            // Cada matrícula crea su propio registro de tutor; si este todavía
            // no tiene los datos, se buscan en otro registro de la misma persona.
            $previo = Tutor::where('cedula', $tutor->cedula)
                ->where('id', '!=', $tutor->id)
                ->whereNotNull('genero')
                ->latest()
                ->first();

            foreach (array_keys($encargado) as $campo) {
                $encargado[$campo] = $tutor->$campo ?? $previo?->$campo;
            }

            // La relación ya dice el género; solo hay que preguntarlo para "Tutor legal".
            $encargado['genero'] = match ($tutor->relacion) {
                'Madre' => 'Femenino',
                'Padre' => 'Masculino',
                default => $encargado['genero'],
            };
        }

        $faltantes = [];
        if (!$estudiante->genero) $faltantes[] = 'est_genero';
        if (!$estudiante->nacionalidad) $faltantes[] = 'est_nacionalidad';
        if ($tipo === 'comedor' && !$estudiante->telefono) $faltantes[] = 'est_telefono';
        if ($tutor && !$esMayor) {
            if (!$encargado['genero']) $faltantes[] = 'tut_genero';
            if (!$encargado['nacionalidad']) $faltantes[] = 'tut_nacionalidad';
            if ($tipo === 'comedor' && !$encargado['fecha_nacimiento']) $faltantes[] = 'tut_fecha_nacimiento';
        }

        return [
            'periodo'      => $periodo,
            'estudiante'   => $estudiante,
            'prematricula' => $prematricula,
            'tutor'        => $tutor,
            'esMayor'      => $esMayor,
            'encargado'    => $encargado,
            'direccion'    => compact('provincia', 'canton', 'distrito', 'poblado'),
            'grado'        => $prematricula->seccion->nombre ?? $prematricula->nivel->nombre ?? '',
            'faltantes'    => $faltantes,
        ];
    }

    /**
     * Lo que el TE-01 pide y ya se sabe por la matrícula, para que el
     * formulario llegue lleno y solo haya que revisarlo.
     */
    private function datosIniciales(string $tipo, array $contexto): array
    {
        if ($tipo !== 'transporte') {
            return [];
        }

        ['estudiante' => $estudiante, 'tutor' => $tutor, 'direccion' => $direccion] = $contexto;
        $especialidad = $this->especialidad($contexto['prematricula']);

        return [
            'fecha_solicitud'    => today()->toDateString(),
            'enc_telefono'       => $tutor?->telefono_principal ?? $estudiante->telefono,
            'enc_correo'         => $tutor?->email ?? $estudiante->email_personal,
            'dir_provincia'      => $direccion['provincia'],
            'dir_canton'         => $direccion['canton'],
            'dir_distrito'       => $direccion['distrito'],
            'dir_poblado'        => $direccion['poblado'],
            'tiene_especialidad' => $especialidad ? 'si' : 'no',
            'especialidad'       => $especialidad,
        ];
    }

    /**
     * Quita los valores vacíos de lo guardado para que no tapen lo que viene
     * de la matrícula. En solicitudes anteriores al TE-01-2027 no existía
     * "tiene_especialidad": se deduce de si se anotó especialidad.
     */
    private function sinVacios(string $tipo, array $guardados): array
    {
        if ($tipo === 'transporte' && $guardados && !isset($guardados['tiene_especialidad'])) {
            $guardados['tiene_especialidad'] = filled($guardados['especialidad'] ?? null) ? 'si' : 'no';
        }

        return array_filter($guardados, fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Nombre y apellidos por separado, como los piden los formularios. Si ya
     * se corrigieron en otra solicitud del estudiante (p. ej. la matrícula
     * solo tenía "tomasa" y en la de transporte se completaron los
     * apellidos), se reutilizan; si no, se separan desde la matrícula.
     */
    private function nombresIniciales(array $contexto): array
    {
        $campos = [
            'est_primer_apellido', 'est_segundo_apellido', 'est_nombre',
            'enc_primer_apellido', 'enc_segundo_apellido', 'enc_nombre',
        ];

        $previa = SolicitudBeca::where('estudiante_id', $contexto['estudiante']->id)
            ->latest('updated_at')
            ->get()
            ->first(fn ($s) => filled($s->dato('enc_nombre')));

        if ($previa) {
            return collect($previa->datos)->only($campos)->all();
        }

        [$estAp1, $estAp2] = $this->separarApellidos($contexto['estudiante']->apellido);
        [$encNombre, $encAp1, $encAp2] = $this->separarNombreCompleto($contexto['tutor']->nombre_completo ?? '');

        return [
            'est_primer_apellido'  => $estAp1,
            'est_segundo_apellido' => $estAp2,
            'est_nombre'           => $contexto['estudiante']->nombre,
            'enc_primer_apellido'  => $encAp1,
            'enc_segundo_apellido' => $encAp2,
            'enc_nombre'           => $encNombre,
        ];
    }

    /**
     * Especialidad técnica según la matrícula: la carrera en nocturna, o el
     * taller del grupo en 10°-12° diurno (en 7°-9° los talleres son
     * exploratorios, no especialidad).
     */
    private function especialidad(Prematricula $prematricula): ?string
    {
        if ($prematricula->carrera) {
            return $prematricula->carrera->nombre;
        }

        if ($prematricula->nivel && in_array((string) $prematricula->nivel->numero, ['10', '11', '12'], true)) {
            return $prematricula->seccion?->talleres->firstWhere('grupo', $prematricula->grupo_taller)?->nombre;
        }

        return null;
    }

    /**
     * La matrícula guarda los apellidos en un solo campo. Es una separación
     * aproximada (falla con apellidos compuestos como "De la O"), por eso
     * en el formulario quedan editables.
     */
    private function separarApellidos(?string $apellidos): array
    {
        $partes = preg_split('/\s+/', trim($apellidos ?? ''), -1, PREG_SPLIT_NO_EMPTY);

        return [array_shift($partes) ?? '', implode(' ', $partes)];
    }

    /**
     * "María José Pérez Rojas" → ['María José', 'Pérez', 'Rojas']: se asume
     * que las dos últimas palabras son los apellidos.
     */
    private function separarNombreCompleto(string $nombreCompleto): array
    {
        $partes = preg_split('/\s+/', trim($nombreCompleto), -1, PREG_SPLIT_NO_EMPTY);

        if (count($partes) >= 3) {
            $ap2 = array_pop($partes);
            $ap1 = array_pop($partes);
            return [implode(' ', $partes), $ap1, $ap2];
        }

        return [$partes[0] ?? '', $partes[1] ?? '', ''];
    }
}
