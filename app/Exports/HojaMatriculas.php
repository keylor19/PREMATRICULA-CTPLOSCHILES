<?php

namespace App\Exports;

use App\Models\Prematricula;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Base de las hojas del Excel de matrículas: trae todos los datos que lleva
 * la boleta (estudiante, padre y madre, hasta tres encargados, documentos,
 * quién la registró) y cada hoja agrega sus columnas propias (sección y
 * taller, especialidad/carrera, o los campos de Plan Nacional) después del
 * nivel.
 */
abstract class HojaMatriculas implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnWidths, WithStrictNullComparison
{
    private const RELACIONES = [
        'estudiante.familiares', 'tutor', 'tutores', 'nivel', 'seccion.talleres', 'carrera',
        'documentos', 'periodo', 'modalidad', 'user',
        'tallerSegundaOpcion.seccion', 'tallerTerceraOpcion.seccion', 'tallerCuartaOpcion.seccion',
        'carreraSegundaOpcion', 'carreraTerceraOpcion', 'carreraCuartaOpcion',
    ];

    private const DOCUMENTOS = [
        'cedula_estudiante' => 'Cédula del estudiante',
        'cedula_encargado'  => 'Cédula del encargado',
        'notas'             => 'Certificado de notas',
        'foto'              => 'Foto',
        'prueba_admision'   => 'Prueba de admisión',
        'pase'              => 'PASE',
    ];

    private ?array $columnas = null;

    public function __construct(
        public int $periodoId,
        public int $modalidadId
    ) {}

    /** Filtro propio de la hoja (sección, carrera, sin sección...). */
    abstract protected function filtrar(Builder $consulta): Builder;

    /** Columnas propias de la hoja: ['Encabezado' => fn (Prematricula $p) => valor]. */
    abstract protected function columnasPropias(): array;

    /** Orden de las filas. */
    protected function ordenar(Builder $consulta): Builder
    {
        return $consulta->orderBy('created_at');
    }

    public function headings(): array
    {
        return array_keys($this->columnas());
    }

    public function collection(): Enumerable
    {
        $consulta = Prematricula::where('periodo_id', $this->periodoId)
            ->where('modalidad_id', $this->modalidadId)
            ->with(self::RELACIONES);

        $prematriculas = $this->ordenar($this->filtrar($consulta))->get();
        $columnas = $this->columnas();

        return $prematriculas->values()->map(function (Prematricula $p, int $i) use ($columnas) {
            $fila = [];
            foreach ($columnas as $valor) {
                $dato = $valor($p, $i);
                $fila[] = ($dato === null || $dato === '') ? '—' : $dato;
            }
            return $fila;
        });
    }

    public function styles(Worksheet $sheet): array
    {
        // Encabezado fijo y las columnas de nombre/cédula siempre visibles al desplazarse.
        $sheet->freezePane('E2');

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1e3a6e']],
                'alignment' => ['wrapText' => true, 'vertical' => 'center'],
            ],
        ];
    }

    public function columnWidths(): array
    {
        $anchos = [];
        foreach (array_keys($this->columnas()) as $i => $encabezado) {
            $letra = Coordinate::stringFromColumnIndex($i + 1);
            $anchos[$letra] = match (true) {
                $encabezado === 'N°' => 5,
                in_array($encabezado, ['Edad', 'Grupo'], true) => 8,
                $encabezado === 'Cantidad de hijos' => 10,
                str_contains($encabezado, 'Dirección'), $encabezado === 'Documentos' => 40,
                str_contains($encabezado, 'Correo'), str_contains($encabezado, 'Nombre') => 28,
                default => 18,
            };
        }
        return $anchos;
    }

    /** Título de hoja válido para Excel: sin caracteres prohibidos y máximo 31 caracteres. */
    protected function tituloSeguro(string $titulo): string
    {
        return mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $titulo), 0, 31);
    }

    private function columnas(): array
    {
        return $this->columnas ??= array_merge(
            $this->columnasEstudiante(),
            ['Nivel' => fn ($p) => $p->nivel?->nombre],
            $this->columnasPropias(),
            [
                'Centro educativo de procedencia' => fn ($p) => $p->colegio_procedencia,
                'Año cursado anteriormente'       => fn ($p) => $p->anio_cursado_anterior,
            ],
            $this->columnasFamiliar('padre', 'Padre'),
            $this->columnasFamiliar('madre', 'Madre'),
            $this->columnasEncargado(0, 'Encargado principal'),
            $this->columnasEncargado(1, 'Encargado 2'),
            $this->columnasEncargado(2, 'Encargado 3'),
            [
                'Documentos'     => fn ($p) => $this->documentos($p),
                'Registrado por' => fn ($p) => $p->user?->name,
                'Fecha de registro' => fn ($p) => $p->created_at?->format('d/m/Y H:i'),
            ],
        );
    }

    private function columnasEstudiante(): array
    {
        return [
            'N°'                     => fn ($p, $i) => $i + 1,
            'Código'                 => fn ($p) => $p->codigo,
            'Nombre del estudiante'  => fn ($p) => trim($p->estudiante->nombre . ' ' . $p->estudiante->apellido),
            'Cédula'                 => fn ($p) => $p->estudiante->cedula,
            'Edad'                   => fn ($p) => $p->estudiante->fecha_nacimiento?->age,
            'Fecha de nacimiento'    => fn ($p) => $p->estudiante->fecha_nacimiento?->format('d/m/Y'),
            'Género'                 => fn ($p) => $p->estudiante->genero,
            'Nacionalidad'           => fn ($p) => $p->estudiante->nacionalidad,
            'Dirección del estudiante' => fn ($p) => $p->estudiante->direccion,
            'Teléfono del estudiante'  => fn ($p) => $p->estudiante->telefono,
            'Correo MEP'             => fn ($p) => $p->estudiante->email_mep,
            'Correo personal'        => fn ($p) => $p->estudiante->email_personal,
            'Cantidad de hijos'      => fn ($p) => $p->estudiante->cantidad_hijos,
            'Adecuación'             => fn ($p) => $p->estudiante->adecuacion ?: 'No aplica',
            'Tipo de discapacidad'   => fn ($p) => $p->estudiante->tipo_discapacidad,
            'Boleta de ubicación'    => fn ($p) => $p->estudiante->boleta_ubicacion,
            'Nivel de funcionamiento' => fn ($p) => $p->estudiante->nivel_funcionamiento,
        ];
    }

    private function columnasFamiliar(string $tipo, string $etiqueta): array
    {
        $f = fn ($p) => $p->estudiante->familiares->firstWhere('tipo', $tipo);

        return [
            "$etiqueta: nombre"     => fn ($p) => $f($p)?->nombre_completo,
            "$etiqueta: cédula"     => fn ($p) => $f($p)?->cedula,
            "$etiqueta: teléfono"   => fn ($p) => $f($p)?->telefono_principal,
            "$etiqueta: teléfono 2" => fn ($p) => $f($p)?->telefono_secundario,
            "$etiqueta: correo"     => fn ($p) => $f($p)?->email,
            "$etiqueta: ocupación"  => fn ($p) => $f($p)?->ocupacion,
            "$etiqueta: dirección"  => fn ($p) => $f($p)?->direccion,
        ];
    }

    private function columnasEncargado(int $posicion, string $etiqueta): array
    {
        $e = fn ($p) => $this->encargados($p)->get($posicion);

        return [
            "$etiqueta: nombre"     => fn ($p) => $e($p)?->nombre_completo,
            "$etiqueta: relación"   => fn ($p) => $e($p)?->relacion,
            "$etiqueta: cédula"     => fn ($p) => $e($p)?->cedula,
            "$etiqueta: teléfono"   => fn ($p) => $e($p)?->telefono_principal,
            "$etiqueta: teléfono 2" => fn ($p) => $e($p)?->telefono_secundario,
            "$etiqueta: correo"     => fn ($p) => $e($p)?->email,
            "$etiqueta: ocupación"  => fn ($p) => $e($p)?->ocupacion,
            "$etiqueta: dirección"  => fn ($p) => $e($p)?->direccion,
        ];
    }

    /** Mismo orden que la boleta: el principal primero, luego por orden. */
    private function encargados(Prematricula $p): Collection
    {
        if ($p->tutores->isEmpty()) {
            return collect([$p->tutor])->filter()->values();
        }

        return $p->tutores
            ->sortBy(fn ($t) => [$t->pivot->principal ? 0 : 1, $t->pivot->orden ?? 9])
            ->values();
    }

    private function documentos(Prematricula $p): string
    {
        return $p->documentos->map(function ($d) {
            $nombre = self::DOCUMENTOS[$d->tipo] ?? ucfirst(str_replace('_', ' ', $d->tipo));
            return $nombre . ' (' . ($d->entregado_fisico ? 'en físico' : 'digital') . ')';
        })->implode('; ');
    }

    /** Taller elegido como opción (2ª-4ª): "7-1 — Turismo (Grupo A)". */
    protected function nombreTallerOpcion($taller): ?string
    {
        return $taller ? ($taller->seccion?->nombre . ' — ' . $taller->nombre . ' (Grupo ' . $taller->grupo . ')') : null;
    }
}
