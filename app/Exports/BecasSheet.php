<?php

namespace App\Exports;

use App\Models\SolicitudBeca;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Una hoja del Excel de becas: todas las solicitudes de un tipo. */
class BecasSheet implements FromCollection, WithHeadings, WithTitle, WithStyles, WithColumnWidths, WithStrictNullComparison
{
    private ?array $columnas = null;

    public function __construct(
        public int $periodoId,
        public ?int $modalidadId,
        public string $tipo,
    ) {}

    public function title(): string
    {
        return $this->tipo === 'transporte' ? 'Transporte' : 'Comedor';
    }

    public function headings(): array
    {
        return array_keys($this->columnas());
    }

    public function collection(): Collection
    {
        $solicitudes = SolicitudBeca::where('solicitudes_beca.periodo_id', $this->periodoId)
            ->where('tipo', $this->tipo)
            ->when($this->modalidadId, fn ($q) => $q->whereHas(
                'prematricula', fn ($p) => $p->where('modalidad_id', $this->modalidadId)
            ))
            ->with(['estudiante', 'user', 'prematricula.modalidad', 'prematricula.nivel', 'prematricula.seccion', 'prematricula.carrera', 'prematricula.tutor'])
            ->get()
            // Como se pasa lista: por nivel, sección y apellido.
            ->sortBy(fn (SolicitudBeca $s) => [
                $s->prematricula?->modalidad?->nombre ?? '',
                (int) ($s->prematricula?->nivel?->numero ?? 99),
                $s->prematricula?->seccion?->numero ?? 99,
                $s->prematricula?->carrera?->nombre ?? '',
                mb_strtoupper($s->estudiante?->apellido . ' ' . $s->estudiante?->nombre),
            ])
            ->values();

        $columnas = $this->columnas();

        return $solicitudes->map(function (SolicitudBeca $s, int $i) use ($columnas) {
            $fila = [];
            foreach ($columnas as $valor) {
                $dato = $valor($s, $i);
                $fila[] = ($dato === null || $dato === '') ? '—' : $dato;
            }
            return $fila;
        });
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('D2');
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->tipo === 'transporte' ? '0369a1' : 'c2410c']],
                'alignment' => ['wrapText' => true, 'vertical' => 'center'],
            ],
        ];
    }

    public function columnWidths(): array
    {
        $anchos = [];
        foreach (array_keys($this->columnas()) as $i => $encabezado) {
            $anchos[Coordinate::stringFromColumnIndex($i + 1)] = match (true) {
                $encabezado === 'N°' => 5,
                in_array($encabezado, ['Estudiante', 'Encargado', 'Dirección', 'Medio de transporte', 'Especialidad', 'Becas que recibe'], true) => 32,
                str_contains($encabezado, 'Correo'), $encabezado === 'Registrada por' => 26,
                default => 14,
            };
        }
        return $anchos;
    }

    private function columnas(): array
    {
        $comunes = [
            'N°'         => fn ($s, $i) => $i + 1,
            'Cédula'     => fn ($s) => $s->estudiante?->cedula,
            'Estudiante' => fn ($s) => trim($s->estudiante?->apellido . ' ' . $s->estudiante?->nombre),
            'Modalidad'  => fn ($s) => $s->prematricula?->modalidad?->nombre,
            'Nivel'      => fn ($s) => $s->prematricula?->nivel?->nombre,
            'Sección'    => fn ($s) => $s->prematricula?->seccion?->nombre
                ?? ($s->prematricula?->carrera ? 'Por asignar' : null),
            'Carrera / especialidad' => fn ($s) => $s->prematricula?->carrera?->nombre,
            'Encargado'  => fn ($s) => $this->encargado($s),
            'Teléfono'   => fn ($s) => $s->dato('enc_telefono') ?? $s->prematricula?->tutor?->telefono_principal ?? $s->estudiante?->telefono,
        ];

        $propias = $this->tipo === 'transporte'
            ? [
                'Correo'              => fn ($s) => $s->dato('enc_correo') ?? $s->prematricula?->tutor?->email,
                'Dirección'           => fn ($s) => implode(', ', array_filter([
                    $s->dato('dir_provincia'), $s->dato('dir_canton'), $s->dato('dir_distrito'), $s->dato('dir_poblado'),
                ])) ?: $s->estudiante?->direccion,
                'Distancia (km)'      => fn ($s) => is_numeric($s->dato('distancia_km')) ? (float) $s->dato('distancia_km') : null,
                'Medio de transporte' => fn ($s) => collect(SolicitudBeca::mediosMarcados($s->datos ?? []))
                    ->map(fn ($clave) => SolicitudBeca::MEDIOS_TRANSPORTE[$clave])->implode('; '),
                'Costo diario (₡)'    => fn ($s) => is_numeric($c = SolicitudBeca::costoDiario($s->datos ?? [])) ? (float) $c : null,
                'Transporte público adecuado' => fn ($s) => $this->siNo($s->dato('transporte_publico')),
                'Otro centro educativo más cercano' => fn ($s) => $this->siNo($s->dato('otro_centro_cercano')),
                'Especialidad'        => fn ($s) => $s->dato('especialidad'),
            ]
            : [
                'Ratificación'        => fn ($s) => $s->ratificacion ? 'Sí' : 'No',
                'Integrantes del hogar' => fn ($s) => $s->dato('integrantes'),
                'Ingreso mensual (₡)' => fn ($s) => is_numeric($s->dato('ingreso_mensual')) ? (float) $s->dato('ingreso_mensual') : null,
                'Becas que recibe'    => fn ($s) => collect($s->dato('becas', []))
                    ->map(fn ($clave) => SolicitudBeca::BECAS_COMEDOR[$clave] ?? $clave)
                    ->push($s->dato('otra_beca'))->filter()->implode('; '),
            ];

        return $this->columnas ??= $comunes + $propias + [
            'Registrada por' => fn ($s) => $s->user?->name,
            'Fecha'          => fn ($s) => $s->updated_at?->format('d/m/Y'),
        ];
    }

    private function encargado(SolicitudBeca $s): ?string
    {
        $nombre = trim(implode(' ', array_filter([
            $s->dato('enc_nombre'), $s->dato('enc_primer_apellido'), $s->dato('enc_segundo_apellido'),
        ])));

        return $nombre !== '' ? $nombre : $s->prematricula?->tutor?->nombre_completo;
    }

    private function siNo(?string $valor): ?string
    {
        return match ($valor) {
            'si' => 'Sí',
            'no' => 'No',
            default => null,
        };
    }
}
