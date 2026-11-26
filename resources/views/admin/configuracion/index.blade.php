<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 leading-tight">
            Configuración de niveles y secciones
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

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

            {{-- Selector de modalidad --}}
            <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-200">
                <div class="flex gap-3 flex-wrap">
                    @forelse ($modalidades as $m)
                        <a href="{{ route('admin.configuracion.index', ['modalidad_id' => $m->id]) }}"
                            class="px-4 py-2 rounded-md text-sm font-medium border transition-colors
                            {{ $modalidadActual?->id == $m->id
                                ? 'bg-blue-700 text-white border-blue-700'
                                : 'bg-white text-gray-700 border-gray-300 hover:border-blue-400' }}">
                            {{ $m->nombre }}
                        </a>
                    @empty
                        <p class="text-sm text-gray-600">
                            No hay modalidades activas, por eso no hay nada que configurar todavía.
                            Hay que cargar las modalidades (Diurna, Nocturna y Plan Nacional) en el servidor con
                            <code class="text-xs bg-gray-100 px-1 rounded">php artisan db:seed --class=ModalidadSeeder --force</code>.
                        </p>
                    @endforelse
                </div>
            </div>

            @if ($modalidadActual)

                {{-- Formulario agregar nivel --}}
                <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                    <h3 class="text-base font-semibold text-gray-900 mb-4">
                        Agregar nivel — {{ $modalidadActual->nombre }}
                    </h3>
                    <form method="POST" action="{{ route('admin.configuracion.nivel') }}">
                        @csrf
                        <input type="hidden" name="modalidad_id" value="{{ $modalidadActual->id }}">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    @if ($modalidadActual->nombre === 'Diurna')
                                        Número de nivel (7 o 10) *
                                    @else
                                        Nombre corto del nivel *
                                    @endif
                                </label>
                                @if ($modalidadActual->nombre === 'Diurna')
                                    <select name="numero" id="nivel_numero" required onchange="ajustarEspecialidad()" class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">Seleccionar</option>
                                    <option value="7">7° año</option>
                                    <option value="8">8° año</option>
                                    <option value="9">9° año</option>
                                    <option value="10">10° año</option>
                                    <option value="11">11° año</option>
                                    <option value="12">12° año</option>
                                    </select>
                               @else
                             <input type="text" name="numero" placeholder="ej. I, II, III" required autocomplete="off"
                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
@endif
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Nombre completo del nivel *</label>
                                <input type="text" name="nombre"
                                placeholder="{{ $modalidadActual->nombre === 'Diurna' ? 'ej. Sétimo año' : 'ej. Nivel I' }}"
                                required autocomplete="off"
                                class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>

                           @if ($modalidadActual->nombre === 'Diurna')
                            <div class="md:col-span-2">
                                <label class="flex items-start gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="usa_especialidad" value="1" id="usa_especialidad" onchange="ajustarEspecialidad(true)" class="mt-0.5 rounded border-gray-300">
                                    <span>
                                        <strong>Especialidad técnica</strong> (10°, 11° y 12°): se matricula por carrera técnica con cupos por carrera, sin secciones.
                                        Las secciones se crean después, cuando estén formados los grupos.
                                    </span>
                                </label>
                            </div>
                           @endif
                           @if (in_array($modalidadActual->nombre, ['Diurna', 'Plan Nacional']))
                            <div class="bloque-rango-secciones">
                                 <label class="block text-sm font-medium text-gray-700 mb-1">Sección inicio *</label>
                                <input type="number" name="seccion_inicio" min="1" value="1" required
                                 class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                                 <p class="text-xs text-gray-400 mt-1">ej. 1 → primera sección será 7-1</p>
                             </div>
                             <div class="bloque-rango-secciones">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Sección fin *</label>
                            <input type="number" name="seccion_fin" min="1" value="1" required
                             class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                            <p class="text-xs text-gray-400 mt-1">ej. 10 → última sección será 7-10</p>
                            </div>
                            @endif
                        </div>

                        @if (in_array($modalidadActual->nombre, ['Diurna', 'Plan Nacional']))
                        <div class="bg-yellow-50 border border-yellow-100 rounded-md p-3 text-xs text-yellow-700 mb-4 bloque-rango-secciones">
                        ⚠️ Al guardar se crean las secciones que falten. Las que queden fuera del rango se quitan; si ya tienen estudiantes, solo se desactivan.
                        </div>
                        @endif

                        <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium px-5 py-2 rounded-md">
                            Guardar nivel
                        </button>
                    </form>
                </div>

                {{-- Niveles configurados --}}
                @forelse ($niveles as $nivel)
                    <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                        <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">{{ $nivel->nombre }}</h3>
                                <p class="text-xs text-gray-400">
                                    {{ $modalidadActual->nombre }}
                                    @if ($nivel->usa_especialidad) · Especialidad técnica (matrícula por carrera) @endif
                                </p>
                            </div>
                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium {{ $nivel->activo ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-gray-100 text-gray-500' }}">
                                {{ $nivel->activo ? 'Activo' : 'Inactivo' }}
                            </span>
                        </div>

                        @if ($modalidadActual->nombre === 'Diurna' && !$nivel->usa_especialidad)
                            {{-- Vista Diurna: secciones con talleres A y B --}}
                            <div class="divide-y divide-gray-100">
                                @foreach ($nivel->secciones as $seccion)
                                    <div class="p-4">
                                        <div class="flex items-center justify-between mb-3">
                                            <span class="font-semibold text-gray-900 text-sm">{{ $seccion->nombre }}</span>
                                            <form method="POST" action="{{ route('admin.configuracion.seccion.toggle', $seccion) }}">
                                                @csrf
                                                <button type="submit" class="text-xs {{ $seccion->activa ? 'text-red-500 hover:text-red-700' : 'text-green-600 hover:text-green-800' }}">
                                                    {{ $seccion->activa ? 'Desactivar' : 'Activar' }}
                                                </button>
                                            </form>
                                        </div>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            @foreach ([
                                                // Clases escritas completas: Tailwind no genera las que se arman con variables.
                                                'A' => ['caja' => 'border-blue-100 bg-blue-50', 'titulo' => 'text-blue-700', 'boton' => 'bg-blue-600 hover:bg-blue-700'],
                                                'B' => ['caja' => 'border-purple-100 bg-purple-50', 'titulo' => 'text-purple-700', 'boton' => 'bg-purple-600 hover:bg-purple-700'],
                                            ] as $grupo => $color)
                                                @php $taller = $seccion->talleres->where('grupo', $grupo)->first(); @endphp
                                                <div class="border {{ $color['caja'] }} rounded-md p-3">
                                                    <p class="text-xs font-semibold {{ $color['titulo'] }} mb-2">Grupo {{ $grupo }}</p>
                                                    @if ($taller)
                                                        <div class="space-y-2">
                                                            <div class="flex items-start justify-between">
                                                                <div class="{{ $taller->activo ? '' : 'opacity-75' }}">
                                                                    <p class="text-sm font-medium text-gray-900">
                                                                        {{ $taller->nombre }}
                                                                        @unless ($taller->activo)
                                                                            <span class="ml-1 text-xs font-semibold text-gray-500">(Inactivo)</span>
                                                                        @endunless
                                                                    </p>
                                                                    <p class="text-xs text-gray-500 mt-0.5">
                                                                        {{ $taller->cuposOcupados() }} / {{ $taller->capacidad }} cupos ocupados
                                                                        @if ($taller->estaLleno())
                                                                            <span class="text-red-600 font-medium">— LLENO</span>
                                                                        @endif
                                                                    </p>
                                                                </div>
                                                                <div class="flex items-center gap-2 ml-2">
                                                                    <form method="POST" action="{{ route('admin.configuracion.seccion.taller.toggle', $taller) }}">
                                                                        @csrf
                                                                        <button type="submit" class="text-xs {{ $taller->activo ? 'text-red-500 hover:text-red-700' : 'text-green-600 hover:text-green-800' }}">
                                                                            {{ $taller->activo ? 'Desactivar' : 'Activar' }}
                                                                        </button>
                                                                    </form>
                                                                    <form method="POST" action="{{ route('admin.configuracion.seccion.taller.eliminar', $taller) }}"
                                                                        onsubmit="return confirm('¿Eliminar el taller {{ addslashes($taller->nombre) }}? Las matrículas de años anteriores conservan su sección y grupo.')">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="submit" class="text-xs text-red-500 hover:text-red-700" title="Eliminar taller">✕</button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                            <form method="POST" action="{{ route('admin.configuracion.seccion.taller.capacidad', $taller) }}" class="flex gap-2 items-center">
                                                                @csrf
                                                                @method('PATCH')
                                                                <label class="text-xs text-gray-500">Cupos:</label>
                                                                <input type="number" name="capacidad" value="{{ $taller->capacidad }}" min="1" max="100"
                                                                    class="w-16 rounded border-gray-300 shadow-sm text-xs">
                                                                <button type="submit" class="text-xs {{ $color['boton'] }} text-white px-2 py-1 rounded">
                                                                    Guardar
                                                                </button>
                                                            </form>
                                                        </div>
                                                    @else
                                                        <form method="POST" action="{{ route('admin.configuracion.seccion.taller') }}" class="space-y-2">
                                                            @csrf
                                                            <input type="hidden" name="seccion_id" value="{{ $seccion->id }}">
                                                            <input type="hidden" name="grupo" value="{{ $grupo }}">
                                                            <input type="text" name="nombre" placeholder="Nombre del taller" required
                                                                class="w-full rounded-md border-gray-300 shadow-sm text-xs">
                                                            <div class="flex gap-2 items-center">
                                                                <label class="text-xs text-gray-500 whitespace-nowrap">Cupos:</label>
                                                                <input type="number" name="capacidad" value="15" min="1" max="100" required
                                                                    class="w-16 rounded-md border-gray-300 shadow-sm text-xs">
                                                                <button type="submit" class="flex-1 {{ $color['boton'] }} text-white text-xs px-3 py-1.5 rounded-md">
                                                                    Agregar
                                                                </button>
                                                            </div>
                                                        </form>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                        @elseif ($nivel->usa_especialidad)
                            {{-- Diurna 10°-12°: se matricula por carrera técnica (cupo por carrera, sin secciones) --}}
                            @include('admin.configuracion._carreras', ['nivel' => $nivel])

                            {{-- Secciones: se forman después, cuando la administración arma los grupos --}}
                            <div class="p-4 border-t border-gray-100">
                                <p class="text-xs font-medium text-gray-500 uppercase mb-2">Secciones</p>
                                @php $seccionesEsp = $nivel->secciones->sortBy('numero'); @endphp
                                @if ($seccionesEsp->isEmpty())
                                    <p class="text-sm text-gray-500 mb-3">
                                        Todavía no hay secciones: los estudiantes se matriculan solo por carrera técnica.
                                        Cuando la administración forme los grupos, creá aquí las secciones y luego asigná
                                        a cada estudiante la suya desde <strong>Matrículas → Editar</strong>.
                                    </p>
                                @else
                                    <div class="flex flex-wrap gap-2 mb-3">
                                        @foreach ($seccionesEsp as $seccion)
                                            <form method="POST" action="{{ route('admin.configuracion.seccion.toggle', $seccion) }}">
                                                @csrf
                                                <button type="submit" title="{{ $seccion->activa ? 'Desactivar' : 'Activar' }} sección"
                                                    class="text-xs px-3 py-1 rounded-full border {{ $seccion->activa ? 'bg-green-50 text-green-700 border-green-200' : 'bg-gray-100 text-gray-500 border-gray-200' }}">
                                                    {{ $seccion->nombre }}{{ $seccion->activa ? '' : ' (inactiva)' }}
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="flex flex-wrap items-end gap-3">
                                    <form method="POST" action="{{ route('admin.configuracion.nivel.secciones', $nivel) }}" class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        <div>
                                            <label class="block text-xs text-gray-500 mb-1">Desde</label>
                                            <input type="number" name="seccion_inicio" min="1" required
                                                value="{{ $seccionesEsp->isEmpty() ? 1 : $seccionesEsp->first()->numero }}"
                                                class="w-20 rounded-md border-gray-300 shadow-sm text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs text-gray-500 mb-1">Hasta</label>
                                            <input type="number" name="seccion_fin" min="1" required
                                                value="{{ $seccionesEsp->isEmpty() ? 1 : $seccionesEsp->last()->numero }}"
                                                class="w-20 rounded-md border-gray-300 shadow-sm text-sm">
                                        </div>
                                        <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium px-4 py-2 rounded-md">
                                            {{ $seccionesEsp->isEmpty() ? 'Crear secciones' : 'Actualizar secciones' }}
                                        </button>
                                    </form>
                                    @if ($seccionesEsp->isNotEmpty())
                                        <form method="POST" action="{{ route('admin.configuracion.nivel.secciones', $nivel) }}"
                                            onsubmit="return confirm('¿Quitar las secciones de {{ addslashes($nivel->nombre) }}? Las que ya tengan estudiantes asignados quedarán desactivadas.')">
                                            @csrf
                                            <input type="hidden" name="quitar" value="1">
                                            <button type="submit" class="text-xs text-red-500 hover:text-red-700 py-2">Quitar secciones</button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                        @elseif ($modalidadActual->nombre === 'Plan Nacional')
                        {{-- Vista Plan Nacional: solo secciones, sin talleres ni carreras --}}
                        <div class="divide-y divide-gray-100">
                         @forelse ($nivel->secciones as $seccion)
                         <div class="p-4 flex items-center justify-between">
                        <span class="font-semibold text-gray-900 text-sm">{{ $seccion->nombre }}</span>
                         <form method="POST" action="{{ route('admin.configuracion.seccion.toggle', $seccion) }}">
                          @csrf
                            <button type="submit" class="text-xs {{ $seccion->activa ? 'text-red-500 hover:text-red-700' : 'text-green-600 hover:text-green-800' }}">
                        {{ $seccion->activa ? 'Desactivar' : 'Activar' }}
                    </button>
                </form>
            </div>
        @empty
            <div class="p-4 text-sm text-gray-400">No hay secciones generadas para este nivel.</div>
        @endforelse
   
                     </div>
                    @else
                            {{-- Vista Nocturna: carreras técnicas --}}
                            @include('admin.configuracion._carreras', ['nivel' => $nivel])
                        @endif
                    </div>
                @empty
                    <div class="bg-white shadow-sm rounded-lg p-8 border border-gray-200 text-center">
                        <p class="text-sm text-gray-400">No hay niveles configurados para {{ $modalidadActual->nombre }}. Usá el formulario de arriba para agregar el primero.</p>
                    </div>
                @endforelse

            @endif

        </div>
    </div>

    <script>
        // 10°, 11° y 12° de Diurna son especialidad técnica por defecto; en esos
        // niveles no se piden secciones al crearlos.
        function ajustarEspecialidad(manual) {
            const casilla = document.getElementById('usa_especialidad');
            if (!casilla) return;
            if (!manual) {
                const numero = document.getElementById('nivel_numero')?.value;
                casilla.checked = ['10', '11', '12'].includes(numero);
            }
            document.querySelectorAll('.bloque-rango-secciones').forEach(function (el) {
                el.classList.toggle('hidden', casilla.checked);
                el.querySelectorAll('input').forEach(function (i) { i.disabled = casilla.checked; });
            });
        }
    </script>
</x-app-layout>