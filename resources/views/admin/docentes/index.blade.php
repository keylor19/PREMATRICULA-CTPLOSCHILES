<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 leading-tight">
            Gestión de usuarios
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Crear cuenta --}}
            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                <h3 class="text-base font-semibold text-gray-900 mb-4">Crear cuenta de usuario</h3>
                <form method="POST" action="{{ route('admin.docentes.store') }}" autocomplete="off">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nombre completo *</label>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Correo electrónico *</label>
                            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="off"
                                class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Contraseña *</label>
                            <input type="password" name="password" required minlength="8" autocomplete="new-password"
                                class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Confirmar contraseña *</label>
                            <input type="password" name="password_confirmation" required autocomplete="new-password"
                                class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de cuenta *</label>
                            <select name="rol" required class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="docente" @selected(old('rol') === 'docente')>Docente — Solo puede registrar prematrículas</option>
                                <option value="auxiliar" @selected(old('rol') === 'auxiliar')>Auxiliar administrativa — Matricular y gestionar matrículas</option>
                                <option value="admin" @selected(old('rol') === 'admin')>Administrador — Acceso completo al sistema</option>
                            </select>
                        </div>
                        <div class="md:col-span-2" id="bloque-modalidades">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Modalidades en las que puede matricular <span class="text-gray-400 font-normal">(obligatorio para docentes)</span></label>
                            <div class="flex flex-wrap gap-4">
                                @foreach ($modalidades as $modalidad)
                                    <label class="flex items-center gap-2 text-sm text-gray-700">
                                        <input type="checkbox" name="modalidades[]" value="{{ $modalidad->id }}"
                                            @checked(in_array($modalidad->id, array_map('intval', (array) old('modalidades', $seleccionadas ?? []))))
                                            class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                        {{ $modalidad->nombre }}
                                    </label>
                                @endforeach
                            </div>
                            <p class="text-xs text-gray-400 mt-1">Administradores y auxiliares administrativas matriculan en todas sin necesidad de marcarlas.</p>
                        </div>
                        <div class="md:col-span-2">
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="acceso_becas" value="1" @checked(old('acceso_becas'))
                                    class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                Puede llenar formularios de beca (transporte y comedor)
                            </label>
                            <p class="text-xs text-gray-400 mt-1 ml-6">Permite buscar por cédula a cualquier estudiante matriculado. Los administradores ya lo tienen siempre.</p>
                        </div>
                    </div>
                    <button type="submit"
                        class="bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium px-5 py-2 rounded-md">
                        Crear cuenta
                    </button>
                </form>
            </div>

            {{-- Lista de usuarios --}}
            <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
                <div class="p-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-900">Usuarios registrados</h3>
                </div>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nombre</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Correo</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Becas</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Creado</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($usuarios as $usuario)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm text-gray-900">
                                    {{ $usuario->name }}
                                    @if ($usuario->rol === 'docente')
                                        @if ($usuario->modalidades->isEmpty())
                                            <div class="text-xs font-medium text-red-600 mt-0.5">⚠ Sin modalidad: no puede matricular</div>
                                        @else
                                            <div class="text-xs text-gray-400 mt-0.5">{{ $usuario->modalidades->pluck('nombre')->implode(', ') }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $usuario->email }}</td>
                                <td class="px-4 py-3 text-sm">
                                    @if ($usuario->rol === 'superadmin')
                                        <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                            Superadmin
                                        </span>
                                    @elseif ($usuario->rol === 'admin')
                                        <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium bg-purple-50 text-purple-700 border border-purple-200">
                                            Administrador
                                        </span>
                                    @elseif ($usuario->rol === 'auxiliar')
                                        <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium bg-teal-50 text-teal-700 border border-teal-200">
                                            Auxiliar administrativa
                                        </span>
                                    @else
                                        <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                                            Docente
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    @if ($usuario->esAdmin())
                                        <span class="text-xs text-gray-400">Siempre</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.docentes.becas', $usuario) }}">
                                            @csrf
                                            <button type="submit"
                                                class="inline-flex px-2 py-1 rounded-full text-xs font-medium border {{ $usuario->acceso_becas ? 'bg-green-50 text-green-700 border-green-200' : 'bg-gray-50 text-gray-500 border-gray-200' }}"
                                                title="{{ $usuario->acceso_becas ? 'Quitar acceso a becas' : 'Dar acceso a becas' }}">
                                                {{ $usuario->acceso_becas ? 'Con acceso' : 'Sin acceso' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-400">{{ $usuario->created_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-3 whitespace-nowrap">
                                    @if ($usuario->rol === 'superadmin' && !Auth::user()->esSuperAdmin())
                                        <span class="text-xs text-gray-300">Solo un superadmin puede modificarla</span>
                                    @else
                                        <a href="{{ route('admin.docentes.edit', $usuario) }}" class="text-xs text-blue-600 hover:text-blue-800 font-medium">Editar</a>
                                    @endif
                                    @if ($usuario->id === auth()->id())
                                        <span class="text-xs text-gray-300">Tu cuenta</span>
                                    @elseif ($usuario->rol === 'superadmin' && !Auth::user()->esSuperAdmin())
                                    @else
                                        <form method="POST" action="{{ route('admin.docentes.destroy', $usuario) }}"
                                            onsubmit="return confirm('¿Seguro que querés eliminar esta cuenta? Sus matrículas pasarán a tu nombre.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-red-500 hover:text-red-700 font-medium">
                                                Eliminar
                                            </button>
                                        </form>
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-400">
                                    No hay usuarios registrados todavía.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</x-app-layout>