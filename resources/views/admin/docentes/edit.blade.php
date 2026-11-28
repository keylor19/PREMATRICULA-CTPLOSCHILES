<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-bold text-2xl text-gray-900 leading-tight">
                Editar usuario
            </h2>
            <a href="{{ route('admin.docentes.index') }}" class="text-sm text-blue-600 hover:text-blue-800">← Volver a usuarios</a>
        </div>
    </x-slot>

    @php
        $esPropia = $usuario->id === auth()->id();
        $rolFijo  = $usuario->esSuperAdmin() || $esPropia;
        $rolActual = old('rol', $usuario->rol);
        $seleccionadas = $usuario->modalidades->pluck('id')->all();
    @endphp

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if ($errors->any())
                <div class="p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                <h3 class="text-base font-semibold text-gray-900 mb-1">{{ $usuario->name }}</h3>
                <p class="text-xs text-gray-400 mb-4">Tipo de cuenta actual: {{ $usuario->tipoCuenta() }}</p>

                <form method="POST" action="{{ route('admin.docentes.update', $usuario) }}" autocomplete="off">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nombre completo *</label>
                            <input type="text" name="name" value="{{ old('name', $usuario->name) }}" required
                                class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Correo electrónico *</label>
                            <input type="email" name="email" value="{{ old('email', $usuario->email) }}" required autocomplete="off"
                                class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nueva contraseña</label>
                            <input type="password" name="password" minlength="8" autocomplete="new-password"
                                class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                            <p class="text-xs text-gray-400 mt-1">Déjela en blanco para no cambiarla.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Confirmar nueva contraseña</label>
                            <input type="password" name="password_confirmation" autocomplete="new-password"
                                class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de cuenta *</label>
                            @if ($rolFijo)
                                <input type="text" value="{{ $usuario->tipoCuenta() }}" disabled
                                    class="w-full rounded-md border-gray-200 bg-gray-50 text-gray-500 shadow-sm text-sm">
                                <p class="text-xs text-gray-400 mt-1">
                                    {{ $esPropia ? 'No puede cambiar el tipo de su propia cuenta.' : 'El superadministrador solo se cambia desde el servidor.' }}
                                </p>
                            @else
                                <select name="rol" id="rol" required class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="docente" @selected($rolActual === 'docente')>Docente — Solo puede registrar prematrículas</option>
                                    <option value="auxiliar" @selected($rolActual === 'auxiliar')>Auxiliar administrativa — Matricular y gestionar matrículas</option>
                                    <option value="admin" @selected($rolActual === 'admin')>Administrador — Acceso completo al sistema</option>
                                </select>
                            @endif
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
                        @unless ($usuario->esAdmin())
                            <div class="md:col-span-2">
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="acceso_becas" value="1" @checked(old('acceso_becas', $usuario->acceso_becas))
                                        class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                    Puede llenar formularios de beca (transporte y comedor)
                                </label>
                                <p class="text-xs text-gray-400 mt-1 ml-6">Los administradores ya lo tienen siempre.</p>
                            </div>
                        @endunless
                    </div>
                    <div class="flex items-center gap-3">
                        <button type="submit"
                            class="bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium px-5 py-2 rounded-md">
                            Guardar cambios
                        </button>
                        <a href="{{ route('admin.docentes.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
