<?php

namespace App\Exports;

use App\Models\Seccion;
use Illuminate\Database\Eloquent\Builder;

/** Diurna: una hoja por sección, con su taller y, en 10°-12°, la especialidad. */
class SeccionSheet extends HojaMatriculas
{
    public function __construct(
        public Seccion $seccion,
        int $periodoId,
        int $modalidadId
    ) {
        parent::__construct($periodoId, $modalidadId);
    }

    public function title(): string
    {
        return $this->tituloSeguro($this->seccion->nombre);
    }

    protected function filtrar(Builder $consulta): Builder
    {
        return $consulta->where('seccion_id', $this->seccion->id);
    }

    protected function ordenar(Builder $consulta): Builder
    {
        return $consulta->orderBy('grupo_taller')->orderBy('created_at');
    }

    protected function columnasPropias(): array
    {
        return [
            'Sección'             => fn ($p) => $p->seccion?->nombre,
            'Grupo'               => fn ($p) => $p->grupo_taller ? 'Grupo ' . $p->grupo_taller : null,
            'Taller'              => fn ($p) => $p->seccion?->talleres->firstWhere('grupo', $p->grupo_taller)?->nombre,
            'Especialidad técnica' => fn ($p) => $p->carrera?->nombre,
            'Taller 2ª opción'    => fn ($p) => $this->nombreTallerOpcion($p->tallerSegundaOpcion),
            'Taller 3ª opción'    => fn ($p) => $this->nombreTallerOpcion($p->tallerTerceraOpcion),
            'Taller 4ª opción'    => fn ($p) => $this->nombreTallerOpcion($p->tallerCuartaOpcion),
        ];
    }
}
