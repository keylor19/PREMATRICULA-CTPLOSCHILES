<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Modalidad;
use App\Models\Prematricula;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class DocenteController extends Controller
{
    /** Tipos de cuenta que se pueden dar desde el formulario (superadmin no). */
    private const ROLES_ASIGNABLES = ['docente', 'auxiliar', 'admin'];

    /**
     * El docente solo puede matricular en las modalidades que tenga
     * asignadas: sin ninguna, no puede registrar matrículas.
     */
    private const REGLAS_MODALIDADES = [
        'modalidades'   => 'required_if:rol,docente|array',
        'modalidades.*' => 'integer|exists:modalidades,id',
    ];

    private const MENSAJES_MODALIDADES = [
        'modalidades.required_if' => 'Marque al menos una modalidad: sin modalidad el docente no puede matricular.',
        'modalidades.required'    => 'Marque al menos una modalidad: sin modalidad el docente no puede matricular.',
    ];

    public function index()
    {
        $usuarios = User::with('modalidades')->orderBy('rol')->orderBy('name')->get();
        $modalidades = Modalidad::orderBy('id')->get();
        return view('admin.docentes.index', compact('usuarios', 'modalidades'));
    }

    public function store(Request $request)
    {
        $validado = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'rol'      => 'required|in:' . implode(',', self::ROLES_ASIGNABLES),
            'acceso_becas' => 'nullable|boolean',
            ...self::REGLAS_MODALIDADES,
        ], self::MENSAJES_MODALIDADES);

        // Se guarda una sola vez para que la cuenta no quede creada a medias
        // (sin rol o sin permiso) si algo falla.
        $user = new User([
            'name'     => $validado['name'],
            'email'    => $validado['email'],
            'password' => Hash::make($validado['password']),
        ]);
        $user->rol = $validado['rol'];
        $user->acceso_becas = $request->boolean('acceso_becas');
        DB::transaction(function () use ($user, $validado) {
            $user->save();
            $user->modalidades()->sync($validado['modalidades'] ?? []);
        });

        return back()->with('success', "Cuenta de {$user->tipoCuenta()} creada correctamente.");
    }

    public function edit(User $user)
    {
        if ($respuesta = $this->bloquearSuperAdminAjeno($user)) {
            return $respuesta;
        }

        return view('admin.docentes.edit', [
            'usuario' => $user->load('modalidades'),
            'modalidades' => Modalidad::orderBy('id')->get(),
        ]);
    }

    /**
     * Cambia nombre, correo, tipo de cuenta, acceso a becas y, si se
     * escribe, la contraseña. El rol superadmin no se da ni se quita
     * desde aquí (ver php artisan app:hacer-super-admin), y nadie puede
     * cambiar su propio tipo de cuenta para no quedarse sin acceso.
     */
    public function update(Request $request, User $user)
    {
        if ($respuesta = $this->bloquearSuperAdminAjeno($user)) {
            return $respuesta;
        }

        $puedeCambiarRol = !$user->esSuperAdmin() && $user->id !== Auth::id();

        $validado = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'rol'      => $puedeCambiarRol ? 'required|in:' . implode(',', self::ROLES_ASIGNABLES) : 'nullable',
            'acceso_becas' => 'nullable|boolean',
            'modalidades'   => ($puedeCambiarRol ? 'required_if:rol,docente' : ($user->rol === 'docente' ? 'required' : 'nullable')) . '|array',
            'modalidades.*' => 'integer|exists:modalidades,id',
        ], self::MENSAJES_MODALIDADES);

        $user->name  = $validado['name'];
        $user->email = $validado['email'];
        if (!empty($validado['password'])) {
            $user->password = Hash::make($validado['password']);
        }
        if ($puedeCambiarRol) {
            $user->rol = $validado['rol'];
        }
        if (!$user->esAdmin()) {
            $user->acceso_becas = $request->boolean('acceso_becas');
        }
        DB::transaction(function () use ($user, $validado) {
            $user->save();
            $user->modalidades()->sync($validado['modalidades'] ?? []);
        });

        return redirect()->route('admin.docentes.index')
            ->with('success', "Cuenta de {$user->name} actualizada ({$user->tipoCuenta()}).");
    }

    /** Solo un superadmin puede modificar la cuenta de un superadmin. */
    private function bloquearSuperAdminAjeno(User $user)
    {
        if ($user->esSuperAdmin() && !Auth::user()->esSuperAdmin()) {
            return redirect()->route('admin.docentes.index')
                ->with('error', 'Solo un superadmin puede modificar una cuenta de superadmin.');
        }

        return null;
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