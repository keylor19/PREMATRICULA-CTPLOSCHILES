<?php

namespace App\Exports;

use App\Models\SolicitudBeca;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Lista de solicitudes de beca de un período, filtrada por modalidad
 * (o todas) y tipo (o ambos): una hoja por tipo de beca.
 */
class BecasExport implements Export, WithMultipleSheets
{
    public function __construct(
        public int $periodoId,
        public ?int $modalidadId = null,
        public ?string $tipo = null,
    ) {}

    public function sheets(): array
    {
        $tipos = $this->tipo ? [$this->tipo] : array_keys(SolicitudBeca::TIPOS);

        return array_map(
            fn (string $tipo) => new BecasSheet($this->periodoId, $this->modalidadId, $tipo),
            $tipos
        );
    }
}
