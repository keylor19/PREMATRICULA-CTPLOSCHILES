<?php

namespace App\Http\Controllers\Becas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Segundo login de la página de inicio, para el módulo de becas. Usa las
 * mismas cuentas que el de matrícula pero su propio guard ("becas"), así
 * que se puede tener abierto a la vez que el de matrícula sin que uno
 * cierre al otro. Rechaza a quien no tenga el permiso de becas.
 */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login', ['becas' => true]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate('becas');

        /** @var \App\Models\User $usuario */
        $usuario = Auth::guard('becas')->user();

        if (!$usuario->puedeGestionarBecas()) {
            $this->cerrarSesion($request, 'becas');

            throw ValidationException::withMessages([
                'email' => 'Tu cuenta no tiene acceso a los formularios de beca. Pedíselo al administrador.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('becas.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->cerrarSesion($request, 'becas');

        return redirect('/');
    }
}
