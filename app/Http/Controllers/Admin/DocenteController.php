<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prematricula;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class DocenteController extends Controller
{
    public function index()
    {
        $usuarios = User::orderBy('rol')->orderBy('name')->get();
        return view('admin.docentes.index', compact('usuarios'));
    }

    public function store(Request $request)
    {
        $validado = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'rol'      => 'required|in:docente,admin',
            'acceso_becas' => 'nullable|boolean',
        ]);

        // Se guarda una sola vez para que la cuenta no quede creada a medias
        // (sin rol o sin permiso) si algo falla.
        $user = new User([
            'name'     => $validado['name'],
            'email'    => $validado['email'],
            'password' => Hash::make($validado['password']),
        ]);
        $user->rol = $validado['rol'];
        $user->acceso_becas = $request->boolean('acceso_becas');
        $user->save();

        $tipoLabel = $validado['rol'] === 'admin' ? 'Administrador' : 'Docente';

        return back()->with('success', "Cuenta de {$tipoLabel} creada correctamente.");
    }

    /**
     * Da o quita el permiso de llenar formularios de beca. Los admin ya
     * lo tienen siempre, así que solo aplica a docentes.
     */
    public function toggleBecas(User $user)
    {
        if ($user->esAdmin()) {
            return back()->with('error', 'Los administradores ya tienen acceso a becas.');
        }

        $user->acceso_becas = !$user->acceso_becas;
        $user->save();

        return back()->with('success', $user->acceso_becas
            ? "{$user->name} ahora puede llenar formularios de beca."
            : "{$user->name} ya no tiene acceso a los formularios de beca.");
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'No podés eliminar tu propia cuenta.');
        }

        if ($user->esSuperAdmin() && !Auth::user()->esSuperAdmin()) {
            return back()->with('error', 'Solo un superadmin puede eliminar una cuenta de superadmin.');
        }

        // prematriculas.user_id y tutores.user_id borran en cascada: sin
        // esto, eliminar a un docente borraba todas las matrículas que hizo.
        // Se pasan a nombre del admin que elimina la cuenta.
        $traspasadas = DB::transaction(function () use ($user) {
            $cantidad = Prematricula::where('user_id', $user->id)->update(['user_id' => Auth::id()]);
            Tutor::where('user_id', $user->id)->update(['user_id' => Auth::id()]);
            $user->delete();

            return $cantidad;
        });

        return back()->with('success', $traspasadas > 0
            ? "Cuenta eliminada. Sus {$traspasadas} matrícula(s) quedaron a tu nombre y no se perdió ningún dato."
            : 'Cuenta eliminada correctamente.');
    }
}