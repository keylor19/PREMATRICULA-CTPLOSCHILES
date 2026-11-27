<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Administradores y auxiliares administrativas: lista, detalle, edición y Excel de matrículas. */
class GestionaMatriculas
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->gestionaMatriculas()) {
            return $next($request);
        }

        abort(403, 'No tenés permiso para acceder a esta sección.');
    }
}
