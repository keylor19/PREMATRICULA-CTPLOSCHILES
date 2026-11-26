<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nivel extends Model
{
    protected $table = 'niveles';
    protected $fillable = [
    'numero',
    'nombre',
    'seccion_inicio',
    'seccion_fin',
    'usa_especialidad',
    'activo',
    'modalidad_id',
    'periodo_id',
];

    protected $casts = [
        'activo' => 'boolean',
        'usa_especialidad' => 'boolean',
    ];

    /** Números de nivel de Diurna que por defecto son de especialidad técnica. */
    public const NUMEROS_ESPECIALIDAD = ['10', '11', '12'];

    public function talleres()
    {
        return $this->hasMany(Taller::class);
    }

    public function secciones()
    {
        return $this->hasMany(Seccion::class);
    }

    public function prematriculas()
    {
        return $this->hasMany(Prematricula::class);
    }
    public function modalidad()
{
    return $this->belongsTo(Modalidad::class);
}

    public function periodo()
{
    return $this->belongsTo(Periodo::class);
}
public function carreras()
{
    return $this->hasMany(Carrera::class);
}

    /**
     * Deja las secciones del nivel según el rango configurado.
     * Ej: nivel 7, inicio 1, fin 7 → 7-1, 7-2 ... 7-7
     *
     * Crea las que falten y respeta las que ya existen (con sus talleres y
     * su estado). Las que quedan fuera del rango se borran solo si nadie las
     * usa; si alguna matrícula las tiene, se desactivan. Antes se borraba
     * todo y se recreaba, lo que eliminaba los talleres de todo el nivel.
     */
    public function generarSecciones(): void
    {
        $numeros = range($this->seccion_inicio, $this->seccion_fin);

        foreach ($numeros as $i) {
            Seccion::firstOrCreate(
                ['nivel_id' => $this->id, 'numero' => $i],
                ['nombre' => $this->numero . '-' . $i, 'activa' => true],
            );
        }

        $this->quitarSecciones($this->secciones()->whereNotIn('numero', $numeros)->get());
    }

    /**
     * Quita secciones: borra las que no usa ninguna matrícula y desactiva
     * las demás. Devuelve cuántas quedaron desactivadas (no se pudieron borrar).
     */
    public function quitarSecciones(?iterable $secciones = null): int
    {
        $desactivadas = 0;

        foreach ($secciones ?? $this->secciones()->get() as $seccion) {
            $tallerIds = $seccion->talleres()->pluck('id');
            $enUso = Prematricula::where('seccion_id', $seccion->id)
                ->orWhereIn('taller_segunda_opcion_id', $tallerIds)
                ->orWhereIn('taller_tercera_opcion_id', $tallerIds)
                ->orWhereIn('taller_cuarta_opcion_id', $tallerIds)
                ->exists();

            if ($enUso) {
                $seccion->update(['activa' => false]);
                $desactivadas++;
            } else {
                $seccion->delete();
            }
        }

        return $desactivadas;
    }
}