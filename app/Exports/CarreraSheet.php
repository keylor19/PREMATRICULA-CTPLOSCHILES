<?php

namespace App\Exports;

use App\Models\Carrera;
use Illuminate\Database\Eloquent\Builder;

/** Nocturna (carrera técnica) y Diurna 10°-12° (especialidad técnica): una hoja por carrera. */
class CarreraSheet extends HojaMatriculas
{
    public function __construct(
        public Carrera $carrera,
        int $periodoId,
        int $modalidadId
    ) {
        parent::__construct($periodoId, $modalidadId);
    }

    public function title(): string
    {
        return $this->tituloSeguro(($this->carrera->nivel->nombre ?? '') . ' - ' . $this->carrera->nombre);
    }

    protected function filtrar(Builder $consulta): Builder
    {
        return $consulta->where('carrera_id', $this->carrera->id);
    }

    protected function columnasPropias(): array
    {
        return [
            'Carrera / especialidad técnica' => fn ($p) => $p->carrera?->nombre,
            'Sección asignada'  => fn ($p) => $p->seccion?->nombre ?? ($p->modalidad?->nombre === 'Diurna' ? 'Por asignar' : null),
            'Carrera 2ª opción' => fn ($p) => $p->carreraSegundaOpcion?->nombre,
            'Carrera 3ª opción' => fn ($p) => $p->carreraTerceraOpcion?->nombre,
            'Carrera 4ª opción' => fn ($p) => $p->carreraCuartaOpcion?->nombre,
        ];
    }
}
