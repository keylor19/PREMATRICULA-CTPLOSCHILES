<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Carrera extends Model
{
    protected $table = 'carreras';

    protected $fillable = [
        'modalidad_id',
        'nivel_id',
        'nombre',
        'capacidad',
        'activa',
    ];

    protected $casts = [
        'activa' => 'boolean',
    ];

    public function modalidad()
    {
        return $this->belongsTo(Modalidad::class);
    }

    public function nivel()
    {
        return $this->belongsTo(Nivel::class);
    }

    public function prematriculas()
    {
        return $this->hasMany(Prematricula::class);
    }

    /**
     * Cupos ocupados en el período activo (las carreras se reutilizan de un
     * año a otro, igual que los talleres).
     */
    public function cuposOcupados(): int
    {
        $periodoId = Periodo::activo()?->id;
        if (!$periodoId) {
            return 0;
        }

        return Prematricula::where('periodo_id', $periodoId)
            ->where('carrera_id', $this->id)
            ->whereIn('estado', ['pendiente', 'aprobada'])
            ->count();
    }

    /**
     * Si alguna matrícula del período activo usa esta carrera (asignada o
     * como 2ª-4ª opción). Las de años anteriores no impiden borrarla.
     */
    public function usadaEnPeriodoActivo(): bool
    {
        $periodoId = Periodo::activo()?->id;
        if (!$periodoId) {
            return false;
        }

        return Prematricula::where('periodo_id', $periodoId)
            ->where(fn ($q) => $q
                ->where('carrera_id', $this->id)
                ->orWhere('carrera_segunda_opcion_id', $this->id)
                ->orWhere('carrera_tercera_opcion_id', $this->id)
                ->orWhere('carrera_cuarta_opcion_id', $this->id))
            ->exists();
    }

    public function cuposDisponibles(): int
    {
        return max(0, $this->capacidad - $this->cuposOcupados());
    }

    public function estaLlena(): bool
    {
        return $this->cuposDisponibles() === 0;
    }
}