<?php

namespace App\Exports;

use App\Models\Seccion;
use Illuminate\Database\Eloquent\Builder;

/** Plan Nacional: una hoja por sección, con sus campos de bajo y alto ciclo. */
class PlanNacionalSheet extends HojaMatriculas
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

    protected function columnasPropias(): array
    {
        return [
            'Sección'              => fn ($p) => $p->seccion?->nombre,
            'Técnica 1'            => fn ($p) => $p->tecnica_1,
            'Técnica 2'            => fn ($p) => $p->tecnica_2,
            'Formación vocacional' => fn ($p) => $p->formacion_vocacional,
            'Técnica'              => fn ($p) => $p->tecnica_3,
            'Seguimiento'          => fn ($p) => $p->seguimiento_pn,
        ];
    }
}
