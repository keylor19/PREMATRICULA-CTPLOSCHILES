@php
    $esTransporte = $tipo === 'transporte';
    $valor = fn (string $clave, $defecto = null) => old($clave, $datos[$clave] ?? $defecto);
    $input = 'w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500';
    $falta = fn (string $campo) => in_array($campo, $faltantes, true);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-bold text-2xl text-gray-900 leading-tight">
                {{ $esTransporte ? 'Formulario TE-01 — Transporte Estudiantil' : 'Formulario de Comedor Estudiantil' }}
            </h2>
            <a href="{{ route('becas.index') }}" class="text-sm text-blue-600 hover:text-blue-800">← Volver</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            @if ($solicitud)
                <div class="mb-4 p-3 bg-blue-50 border border-blue-100 rounded-lg text-xs text-blue-700">
                    Este estudiante ya tiene una solicitud de {{ $tipo }} en {{ $periodo->nombre }}
                    (registrada el {{ $solicitud->created_at->format('d/m/Y') }}). Al guardar se actualiza esa misma solicitud.
                </div>
            @elseif ($ratificacion)
                <div class="mb-4 p-3 bg-emerald-50 border border-emerald-100 rounded-lg text-xs text-emerald-700">
                    El estudiante ya tuvo esta beca el período anterior: se cargaron los datos que se llenaron esa vez. Revisalos y actualizá lo que haya cambiado.
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
                    Revisá los campos marcados.
                </div>
            @endif

            <form method="POST" action="{{ route('becas.guardar', [$tipo, $estudiante]) }}" class="space-y-6">
                @csrf

                @if ($esTransporte)
                    <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de la solicitud *</label>
                        <input type="date" name="fecha_solicitud" value="{{ $valor('fecha_solicitud') }}" max="{{ today()->toDateString() }}" required class="{{ $input }} max-w-xs">
                        @error('fecha_solicitud') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endif

                {{-- 1. Estudiante --}}
                <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-semibold text-gray-900">1. Datos del solicitante</h3>
                        <span class="text-xs text-gray-400">Cargado de la matrícula</span>
                    </div>
                    <dl class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        @include('becas.partials.dato', ['etiqueta' => 'Nombre', 'valor' => $estudiante->nombre . ' ' . $estudiante->apellido])
                        @include('becas.partials.dato', ['etiqueta' => 'Cédula', 'valor' => $estudiante->cedula])
                        @include('becas.partials.dato', ['etiqueta' => 'Fecha de nacimiento', 'valor' => optional($estudiante->fecha_nacimiento)->format('d/m/Y')])
                        @include('becas.partials.dato', ['etiqueta' => 'Grado', 'valor' => $grado])
                        @unless ($falta('est_genero'))
                            @include('becas.partials.dato', ['etiqueta' => 'Género', 'valor' => $estudiante->genero])
                        @endunless
                        @unless ($falta('est_nacionalidad'))
                            @include('becas.partials.dato', ['etiqueta' => 'Nacionalidad', 'valor' => $estudiante->nacionalidad])
                        @endunless
                        @if (!$esTransporte && !$falta('est_telefono'))
                            @include('becas.partials.dato', ['etiqueta' => 'Teléfono', 'valor' => $estudiante->telefono])
                        @endif
                    </dl>

                    @if ($falta('est_genero') || $falta('est_nacionalidad') || $falta('est_telefono'))
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4 pt-4 border-t border-dashed border-amber-200">
                            @if ($falta('est_genero'))
                                @include('becas.partials.faltante', ['campo' => 'est_genero', 'etiqueta' => 'Género del estudiante', 'tipoCampo' => 'genero'])
                            @endif
                            @if ($falta('est_nacionalidad'))
                                @include('becas.partials.faltante', ['campo' => 'est_nacionalidad', 'etiqueta' => 'Nacionalidad del estudiante', 'placeholder' => 'Costarricense'])
                            @endif
                            @if ($falta('est_telefono'))
                                @include('becas.partials.faltante', ['campo' => 'est_telefono', 'etiqueta' => 'Teléfono del estudiante', 'tipoCampo' => 'tel'])
                            @endif
                        </div>
                    @endif
                </div>

                {{-- 2. Encargado --}}
                <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-semibold text-gray-900">2. Datos del encargado legal</h3>
                        <span class="text-xs text-gray-400">Cargado de la matrícula</span>
                    </div>
                    @if ($esMayor)
                        <p class="text-sm text-gray-600">El estudiante es mayor de edad y es su propio encargado.</p>
                    @elseif (!$tutor)
                        <p class="text-sm text-gray-600">La matrícula no tiene encargado registrado.</p>
                    @else
                        <dl class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            @include('becas.partials.dato', ['etiqueta' => 'Nombre', 'valor' => $tutor->nombre_completo])
                            @include('becas.partials.dato', ['etiqueta' => 'Cédula', 'valor' => $tutor->cedula])
                            @include('becas.partials.dato', ['etiqueta' => 'Relación', 'valor' => $tutor->relacion])
                            @unless ($esTransporte)
                                @include('becas.partials.dato', ['etiqueta' => 'Teléfono', 'valor' => $tutor->telefono_principal])
                            @endunless
                            @unless ($falta('tut_genero'))
                                @include('becas.partials.dato', ['etiqueta' => 'Género', 'valor' => $encargado['genero']])
                            @endunless
                            @unless ($falta('tut_nacionalidad'))
                                @include('becas.partials.dato', ['etiqueta' => 'Nacionalidad', 'valor' => $encargado['nacionalidad']])
                            @endunless
                            @if (!$esTransporte && !$falta('tut_fecha_nacimiento'))
                                @include('becas.partials.dato', ['etiqueta' => 'Fecha de nacimiento', 'valor' => optional($encargado['fecha_nacimiento'])->format('d/m/Y')])
                            @endif
                        </dl>

                        @if ($falta('tut_genero') || $falta('tut_nacionalidad') || $falta('tut_fecha_nacimiento'))
                            <div class="mt-4 pt-4 border-t border-dashed border-amber-200">
                                <p class="text-xs text-amber-700 mb-3">La matrícula no pide estos datos del encargado. Se guardan para no tener que pedirlos otra vez.</p>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    @if ($falta('tut_genero'))
                                        @include('becas.partials.faltante', ['campo' => 'tut_genero', 'etiqueta' => 'Género del encargado', 'tipoCampo' => 'genero'])
                                    @endif
                                    @if ($falta('tut_nacionalidad'))
                                        @include('becas.partials.faltante', ['campo' => 'tut_nacionalidad', 'etiqueta' => 'Nacionalidad del encargado', 'placeholder' => 'Costarricense'])
                                    @endif
                                    @if ($falta('tut_fecha_nacimiento'))
                                        @include('becas.partials.faltante', ['campo' => 'tut_fecha_nacimiento', 'etiqueta' => 'Fecha de nacimiento del encargado', 'tipoCampo' => 'date'])
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endif

                    @if ($esTransporte)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4 pt-4 border-t border-gray-100">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Teléfono *</label>
                                <input type="tel" name="enc_telefono" value="{{ $valor('enc_telefono') }}" required class="{{ $input }}">
                                @error('enc_telefono') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Correo electrónico</label>
                                <input type="email" name="enc_correo" value="{{ $valor('enc_correo') }}" class="{{ $input }}">
                                @error('enc_correo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endif
                </div>

                    {{-- Nombres separados, como van impresos en el formulario --}}
                    <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                        <h3 class="text-base font-semibold text-gray-900 mb-1">Nombres como van en el formulario</h3>
                        <p class="text-xs text-gray-500 mb-4">
                            Se separaron automáticamente desde la matrícula. Revisalos y completá lo que falte (por ejemplo, si el encargado quedó registrado sin apellidos).
                        </p>
                        @foreach (['est' => 'Estudiante', 'enc' => 'Encargado'] as $prefijo => $titulo)
                            <p class="text-xs font-semibold text-gray-600 uppercase mb-2 {{ $loop->first ? '' : 'mt-4' }}">{{ $titulo }}</p>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                @foreach (['primer_apellido' => 'Primer apellido', 'segundo_apellido' => 'Segundo apellido', 'nombre' => 'Nombre'] as $campo => $etiqueta)
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">{{ $etiqueta }}{{ $campo !== 'segundo_apellido' ? ' *' : '' }}</label>
                                        <input type="text" name="{{ $prefijo }}_{{ $campo }}" value="{{ $valor($prefijo . '_' . $campo) }}"
                                            @if ($campo !== 'segundo_apellido') required @endif class="{{ $input }}">
                                        @error($prefijo . '_' . $campo)
                                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                @if ($esTransporte)
                    {{-- 3. Dirección --}}
                    <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                        <h3 class="text-base font-semibold text-gray-900 mb-1">3. Dirección de la residencia del estudiante</h3>
                        <p class="text-xs text-gray-500 mb-4">Se cargó desde la matrícula. Revisala y completá lo que falte.</p>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            @foreach (['dir_provincia' => 'Provincia', 'dir_canton' => 'Cantón', 'dir_distrito' => 'Distrito', 'dir_poblado' => 'Poblado'] as $campo => $etiqueta)
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">{{ $etiqueta }} *</label>
                                    <input type="text" name="{{ $campo }}" value="{{ $valor($campo) }}" required class="{{ $input }}">
                                    @error($campo) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- 4. Acceso al centro educativo --}}
                    <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200 space-y-5">
                        <h3 class="text-base font-semibold text-gray-900">4. Datos sobre el acceso al centro educativo</h3>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Distancia en km (un solo sentido) de la residencia al centro educativo *</label>
                            <input type="number" name="distancia_km" step="0.1" min="0" value="{{ $valor('distancia_km') }}" required class="{{ $input }} max-w-xs">
                            <p class="mt-1 text-xs text-gray-500">Debe ser el centro educativo más cercano a su lugar de residencia.</p>
                            @error('distancia_km') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        @foreach (['transporte_publico' => '¿Hay transporte público adecuado a los horarios?', 'otro_centro_cercano' => '¿Hay otro centro educativo más cercano?'] as $campo => $pregunta)
                            <div>
                                <p class="text-sm font-medium text-gray-700 mb-1">{{ $pregunta }} *</p>
                                <div class="flex gap-6">
                                    @foreach (['si' => 'Sí', 'no' => 'No'] as $opcion => $etiqueta)
                                        <label class="flex items-center gap-2 text-sm text-gray-700">
                                            <input type="radio" name="{{ $campo }}" value="{{ $opcion }}" required @checked($valor($campo) === $opcion)
                                                class="text-blue-600 focus:ring-blue-500">
                                            {{ $etiqueta }}
                                        </label>
                                    @endforeach
                                </div>
                                @error($campo) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>

                    {{-- 5. Especialidad técnica --}}
                    <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900">5. Datos especialidad técnica profesional</h3>
                        <div>
                            <p class="text-sm font-medium text-gray-700 mb-1">¿Está matriculado en una especialidad técnica? *</p>
                            <div class="flex gap-6">
                                @foreach (['si' => 'Sí', 'no' => 'No'] as $opcion => $etiqueta)
                                    <label class="flex items-center gap-2 text-sm text-gray-700">
                                        <input type="radio" name="tiene_especialidad" value="{{ $opcion }}" required @checked($valor('tiene_especialidad') === $opcion)
                                            class="text-blue-600 focus:ring-blue-500">
                                        {{ $etiqueta }}
                                    </label>
                                @endforeach
                            </div>
                            @error('tiene_especialidad') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div id="bloque-especialidad">
                            <label class="block text-sm font-medium text-gray-700 mb-1">¿En cuál especialidad? *</label>
                            <input type="text" name="especialidad" id="especialidad" value="{{ $valor('especialidad') }}" class="{{ $input }}">
                            @error('especialidad') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- 6. Medio de transporte --}}
                    <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900">6. Medio de transporte que requiere</h3>
                        <div>
                            <p class="text-sm font-medium text-gray-700 mb-2">Seleccione una opción *</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                @foreach (\App\Models\SolicitudBeca::MEDIOS_TRANSPORTE as $clave => [$etiqueta, $llevaCosto])
                                    <label class="flex items-center gap-2 text-sm text-gray-700">
                                        <input type="radio" name="medio_transporte" value="{{ $clave }}" data-costo="{{ $llevaCosto ? '1' : '0' }}" required
                                            @checked($valor('medio_transporte') === $clave) class="text-blue-600 focus:ring-blue-500">
                                        {{ $etiqueta }}
                                    </label>
                                @endforeach
                            </div>
                            @error('medio_transporte') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div id="bloque-costo">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Costo diario (CRC) — transporte público (ARESEP), ida y regreso</label>
                            <input type="number" name="costo_diario" id="costo_diario" step="1" min="0" value="{{ $valor('costo_diario') }}" class="{{ $input }} max-w-xs">
                            <p id="costo-no-aplica" class="mt-1 text-xs text-gray-400 hidden">No se indica costo si es acuático ni 4x4 (ni bus contratado).</p>
                            @error('costo_diario') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg text-xs text-gray-600">
                        <strong>Declaración jurada:</strong> la firma del estudiante mayor de edad o del encargado legal se hace a mano en el formulario impreso.
                    </div>

                    {{-- Uso del centro educativo --}}
                    <div class="bg-teal-50 shadow-sm rounded-lg p-6 border border-teal-200 space-y-5">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Para uso del centro educativo</h3>
                            <p class="text-xs text-gray-500">Opcional: se puede completar después, al revisar la solicitud. Las firmas y el sello van a mano.</p>
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-teal-800 uppercase mb-2">Recibido</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Fecha de recibido</label>
                                    <input type="date" name="recibido_fecha" value="{{ $valor('recibido_fecha') }}" class="{{ $input }}">
                                    @error('recibido_fecha') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Nombre de quien recibe</label>
                                    <input type="text" name="recibido_nombre" value="{{ $valor('recibido_nombre') }}" class="{{ $input }}">
                                    @error('recibido_nombre') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-dashed border-teal-200">
                            <p class="text-xs font-semibold text-teal-800 uppercase mb-2">Revisión del centro educativo</p>
                            <div class="flex gap-6 mb-4">
                                @foreach (\App\Models\SolicitudBeca::REVISION as $opcion => $etiqueta)
                                    <label class="flex items-center gap-2 text-sm text-gray-700">
                                        <input type="radio" name="revision_resultado" value="{{ $opcion }}" @checked($valor('revision_resultado') === $opcion)
                                            class="text-teal-600 focus:ring-teal-500">
                                        {{ $etiqueta }}
                                    </label>
                                @endforeach
                            </div>
                            @error('revision_resultado') <p class="mb-2 text-xs text-red-600">{{ $message }}</p> @enderror
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Fecha de revisión</label>
                                    <input type="date" name="revision_fecha" value="{{ $valor('revision_fecha') }}" class="{{ $input }}">
                                    @error('revision_fecha') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">N° de ruta (si cumple; NUEVA si no tiene)</label>
                                    <input type="text" name="ruta" value="{{ $valor('ruta') }}" class="{{ $input }}">
                                    @error('ruta') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Observaciones</label>
                                    <input type="text" name="observaciones" value="{{ $valor('observaciones') }}" maxlength="80" class="{{ $input }}">
                                    @error('observaciones') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    {{-- Comedor --}}
                    <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                        <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                            <input type="checkbox" name="ratificacion" value="1" @checked(old('ratificacion', $ratificacion))
                                class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                            Ratificación (ya tenía la beca de comedor)
                        </label>
                    </div>

                    <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900">3. Integrantes del grupo familiar</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">¿Con cuántos integrantes vive? *</label>
                                <input type="number" name="integrantes" min="1" max="30" value="{{ $valor('integrantes') }}" required class="{{ $input }}">
                                @error('integrantes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Ingreso mensual de la familia (₡) *</label>
                                <input type="number" name="ingreso_mensual" min="0" step="1" value="{{ $valor('ingreso_mensual') }}" required class="{{ $input }}">
                                @error('ingreso_mensual') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200 space-y-3">
                        <h3 class="text-base font-semibold text-gray-900">4. Becas que recibe</h3>
                        <div class="flex flex-wrap gap-6">
                            @foreach (\App\Models\SolicitudBeca::BECAS_COMEDOR as $clave => $etiqueta)
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" name="becas[]" value="{{ $clave }}" @checked(in_array($clave, old('becas', $datos['becas'] ?? []), true))
                                        class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                    {{ $etiqueta }}
                                </label>
                            @endforeach
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Beca de otra entidad (especificar)</label>
                            <input type="text" name="otra_beca" value="{{ $valor('otra_beca') }}" class="{{ $input }}">
                        </div>
                    </div>
                @endif

                <div class="flex justify-end">
                    <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium px-6 py-3 rounded-md">
                        Guardar solicitud
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($esTransporte)
        <script>
            // El TE-01 solo permite anotar costo ARESEP para algunos medios.
            (function () {
                const costo = document.getElementById('costo_diario');
                const aviso = document.getElementById('costo-no-aplica');
                function actualizar() {
                    const elegido = document.querySelector('input[name="medio_transporte"]:checked');
                    const aplica = !elegido || elegido.dataset.costo === '1';
                    costo.disabled = !aplica;
                    if (!aplica) costo.value = '';
                    aviso.classList.toggle('hidden', aplica);
                }
                document.querySelectorAll('input[name="medio_transporte"]').forEach(r => r.addEventListener('change', actualizar));
                actualizar();
            })();

            // "¿En cuál especialidad?" solo aplica si respondió SÍ.
            (function () {
                const bloque = document.getElementById('bloque-especialidad');
                const campo = document.getElementById('especialidad');
                function actualizar() {
                    const si = document.querySelector('input[name="tiene_especialidad"]:checked')?.value === 'si';
                    bloque.classList.toggle('hidden', !si);
                    campo.required = si;
                }
                document.querySelectorAll('input[name="tiene_especialidad"]').forEach(r => r.addEventListener('change', actualizar));
                actualizar();
            })();
        </script>
    @endif
</x-app-layout>
