<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * Junta los espacios repetidos que se escriben en los formularios
 * ("JUAN     PÉREZ" → "JUAN PÉREZ"). Con espacios de más, los nombres se
 * partían en varias líneas en la hoja de matrícula y en las listas.
 * Respeta los saltos de línea de las áreas de texto y no toca contraseñas.
 */
class NormalizarEspacios extends TransformsRequest
{
    private const EXCEPTO = ['password', 'password_confirmation', 'current_password'];

    protected function transform($key, $value)
    {
        if (!is_string($value) || in_array($key, self::EXCEPTO, true)) {
            return $value;
        }

        // Espacios, tabuladores y espacios no separables seguidos → uno solo.
        $valor = preg_replace('/[\h]+/u', ' ', $value) ?? $value;
        // Sin espacios sueltos al inicio o final de cada línea.
        return preg_replace('/ *(\R) */u', '$1', $valor) ?? $value;
    }
}
