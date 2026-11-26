<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;

/** Matrículas sin sección ni carrera asignada (cualquier modalidad). */
class SinSeccionSheet extends HojaMatriculas
{
    public function title(): string
    {
        return 'Sin sección';
    }

    protected function filtrar(Builder $consulta): Builder
    {
        return $consulta->whereNull('seccion_id')->whereNull('carrera_id');
    }

    protected function columnasPropias(): array
    {
        return [
            'Grupo'                => fn ($p) => $p->grupo_taller ? 'Grupo ' . $p->grupo_taller : null,
            'Taller 2ª opción'     => fn ($p) => $this->nombreTallerOpcion($p->tallerSegundaOpcion),
            'Técnica 1'            => fn ($p) => $p->tecnica_1,
            'Técnica 2'            => fn ($p) => $p->tecnica_2,
            'Formación vocacional' => fn ($p) => $p->formacion_vocacional,
            'Técnica'              => fn ($p) => $p->tecnica_3,
            'Seguimiento'          => fn ($p) => $p->seguimiento_pn,
        ];
    }
}
