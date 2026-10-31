<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Cierra solo el login indicado (matrícula = "web", becas = "becas").
     * Si el otro módulo sigue abierto en la misma sesión, se conserva la
     * sesión y su token CSRF para no sacarlo ni romperle los formularios;
     * si no queda nadie, se destruye la sesión completa.
     */
    protected function cerrarSesion(Request $request, string $guard): void
    {
        Auth::guard($guard)->logout();

        $otro = $guard === 'becas' ? 'web' : 'becas';
        if (Auth::guard($otro)->check()) {
            $request->session()->migrate(true);

            return;
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
