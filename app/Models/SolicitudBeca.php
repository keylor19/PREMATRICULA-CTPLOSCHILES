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
     * Opciones de la sección 6 del formulario TE-01, en el orden en que
     * salen impresas (dos columnas, de izquierda a derecha). Se pueden
     * marcar una o varias, con un solo costo diario.
     */
    public const MEDIOS_TRANSPORTE = [
        'autobus_contratado' => 'Autobús o microbús contratado',
        'autobus_publico'    => 'Autobús transporte público',
        'taxi'               => 'Taxi formal (en casos especiales)',
        'cabotaje_mayor'     => 'Cabotaje mayor (Ferry)',
        'cabotaje_menor'     => 'Cabotaje menor (Lancha)',
        'vehiculo_4x4'       => 'Vehículo 4x4 legalizado MOPT (casos excepcionales)',
    ];

    /**
     * Claves de los medios marcados. Las solicitudes viejas guardaban un
     * solo medio en "medio_transporte".
     */
    public static function mediosMarcados(array $datos): array
    {
        $medios = $datos['medios_transporte'] ?? array_filter([$datos['medio_transporte'] ?? null]);

        return array_values(array_filter((array) $medios, fn ($clave) => isset(self::MEDIOS_TRANSPORTE[$clave])));
    }

    /** Costo diario (CRC) de la solicitud: una sola casilla, como en el TE-01. */
    public static function costoDiario(array $datos): ?string
    {
        if (filled($datos['costo_diario'] ?? null)) {
            return (string) $datos['costo_diario'];
        }
        // Formato de prueba que tuvo costo por cada medio: se suma.
        $costos = array_filter($datos['costos_transporte'] ?? [], 'filled');

        return $costos ? (string) array_sum($costos) : null;
    }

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
