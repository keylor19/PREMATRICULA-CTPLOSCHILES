<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Va después de "auth:becas": el usuario ya entró por el login de becas;
 * aquí se revisa que la cuenta siga teniendo el permiso.
 */
class PuedeGestionarBecas
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var \App\Models\User|null $usuario */
        $usuario = Auth::guard('becas')->user();

        if (!$usuario?->puedeGestionarBecas()) {
            abort(403, 'Tu cuenta no tiene acceso a los formularios de beca.');
        }

        return $next($request);
    }
}
