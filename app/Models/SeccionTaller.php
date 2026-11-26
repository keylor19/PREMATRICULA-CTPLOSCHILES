<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeccionTaller extends Model
{
    protected $table = 'seccion_talleres';

    protected $fillable = [
        'seccion_id',
        'grupo',
        'nombre',
        'descripcion',
        'capacidad',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function seccion()
    {
        return $this->belongsTo(Seccion::class);
    }

    /**
     * Cuenta cuántas prematrículas aprobadas o pendientes hay en este
     * grupo/sección dentro del período activo. Las secciones y talleres se
     * reutilizan de un año a otro, así que sin filtrar por período las
     * matrículas del año anterior contaban como cupos ocupados.
     */
    public function cuposOcupados(): int
    {
        $periodoId = Periodo::activo()?->id;
        if (!$periodoId) {
            return 0;
        }

        return Prematricula::where('periodo_id', $periodoId)
            ->where('seccion_id', $this->seccion_id)
            ->where('grupo_taller', $this->grupo)
            ->whereIn('estado', ['pendiente', 'aprobada'])
            ->count();
    }

    /**
     * Si alguna matrícula del período activo usa este taller, ya sea como
     * grupo asignado o como 2ª-4ª opción. Las de años anteriores no cuentan:
     * esas se pueden quedar sin el taller (conservan la sección y el grupo).
     */
    public function usadoEnPeriodoActivo(): bool
    {
        $periodoId = Periodo::activo()?->id;
        if (!$periodoId) {
            return false;
        }

        return Prematricula::where('periodo_id', $periodoId)
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q
                    ->where('seccion_id', $this->seccion_id)
                    ->where('grupo_taller', $this->grupo))
                ->orWhere('taller_segunda_opcion_id', $this->id)
                ->orWhere('taller_tercera_opcion_id', $this->id)
                ->orWhere('taller_cuarta_opcion_id', $this->id))
            ->exists();
    }

    public function cuposDisponibles(): int
    {
        return max(0, $this->capacidad - $this->cuposOcupados());
    }

    public function estaLleno(): bool
    {
        return $this->cuposDisponibles() === 0;
    }
}