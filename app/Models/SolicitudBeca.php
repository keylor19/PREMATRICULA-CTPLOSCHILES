<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolicitudBeca extends Model
{
    protected $table = 'solicitudes_beca';

    protected $fillable = [
        'estudiante_id',
        'periodo_id',
        'prematricula_id',
        'user_id',
        'tipo',
        'ratificacion',
        'datos',
    ];

    protected $casts = [
        'ratificacion' => 'boolean',
        'datos'        => 'array',
    ];

    public const TIPOS = [
        'transporte' => 'Transporte Estudiantil',
        'comedor'    => 'Comedor Estudiantil',
    ];

    /**
     * Opciones de la sección 6 del formulario TE-01-2027, en el orden en que
     * salen impresas (dos columnas, de izquierda a derecha). El valor indica
     * si se anota el costo diario ARESEP: el formulario dice "No indicar si
     * es acuático ni 4x4", y el bus contratado no tiene tarifa ARESEP.
     */
    public const MEDIOS_TRANSPORTE = [
        'autobus_contratado' => ['Autobús o microbús contratado', false],
        'autobus_publico'    => ['Autobús transporte público', true],
        'taxi'               => ['Taxi formal (en casos especiales)', true],
        'cabotaje_mayor'     => ['Cabotaje mayor (Ferry)', false],
        'cabotaje_menor'     => ['Cabotaje menor (Lancha)', false],
        'vehiculo_4x4'       => ['Vehículo 4x4 legalizado MOPT (casos excepcionales)', false],
    ];

    public const REVISION = [
        'cumple'    => 'Cumple',
        'no_cumple' => 'No cumple',
    ];

    public const BECAS_COMEDOR = [
        'avancemos' => 'IMAS Avancemos',
        'crecemos'  => 'IMAS Crecemos',
        'pani'      => 'PANI adolescente madre',
    ];

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function periodo()
    {
        return $this->belongsTo(Periodo::class);
    }

    public function prematricula()
    {
        return $this->belongsTo(Prematricula::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function dato(string $clave, $defecto = null)
    {
        return data_get($this->datos, $clave, $defecto);
    }
}
