<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 leading-tight">
            Dashboard — Matrículas en tiempo real
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Filtros --}}
            <div class="bg-white shadow-sm rounded-lg p-4 border border-gray-200">
                <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap gap-3 items-end">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Período</label>
                        <select name="periodo_id" class="rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500" onchange="this.form.submit()">
                            <option value="">Seleccionar período</option>
                            @foreach ($periodos as $p)
                                <option value="{{ $p->id }}" {{ $periodo?->id == $p->id ? 'selected' : '' }}>
                                    {{ $p->nombre }} {{ $p->activo ? '✓' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Modalidad</label>
                        <select name="modalidad_id" class="rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500" onchange="this.form.submit()">
                            <option value="">Todas las modalidades</option>
                            @foreach ($modalidades as $m)
                                <option value="{{ $m->id }}" {{ $modalidadSeleccionada?->id == $m->id ? 'selected' : '' }}>
                                    {{ $m->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium px-4 py-2 rounded-md">
                        Actualizar
                    </button>
                    @if (request('periodo_id') || request('modalidad_id'))
                        <a href="{{ route('admin.dashboard') }}" class="text-sm text-gray-500 hover:text-gray-700 py-2">
                            Limpiar
                        </a>
                    @endif
                </form>
            </div>

            @if ($periodo)
                <div class="p-3 {{ $periodoActivo?->id == $periodo->id ? 'bg-green-50 border-green-200 text-green-700' : 'bg-gray-50 border-gray-200 text-gray-600' }} border rounded-lg text-sm">
                    📅 <strong>{{ $periodo->nombre }}</strong>
                    — {{ $periodo->fecha_inicio->format('d/m/Y') }} al {{ $periodo->fecha_fin->format('d/m/Y') }}
                    @if ($periodoActivo?->id == $periodo->id && $periodo->estaAbierto())
                        — <span class="font-medium text-green-700">Abierto</span>
                    @elseif ($periodoActivo?->id == $periodo->id)
                        — <span class="font-medium text-yellow-700">Activo pero fuera de fechas</span>
                    @else
                        — <span class="font-medium text-gray-500">Cerrado</span>
                    @endif
                    @if ($modalidadSeleccionada)
                        · Modalidad: <strong>{{ $modalidadSeleccionada->nombre }}</strong>
                    @endif
                </div>

                {{-- Tarjetas de resumen --}}
                @php
                    // Colores e íconos por modalidad (clases escritas completas para Tailwind).
                    $estiloModalidad = [
                        'Diurna'        => ['text-amber-600', 'bg-amber-50 text-amber-600 ring-amber-100', 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z'],
                        'Nocturna'      => ['text-indigo-700', 'bg-indigo-50 text-indigo-600 ring-indigo-100', 'M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z'],
                        'Plan Nacional' => ['text-emerald-600', 'bg-emerald-50 text-emerald-600 ring-emerald-100', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                    ];
                    $tarjetas = [
                        ['Total matriculados', $stats['total'], 'text-blue-700', 'bg-blue-50 text-blue-600 ring-blue-100', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                    ];
                    foreach ($stats['porModalidad'] as $nombre => $cantidad) {
                        [$colorValor, $colorIcono, $icono] = $estiloModalidad[$nombre] ?? $estiloModalidad['Plan Nacional'];
                        $tarjetas[] = [$nombre, $cantidad, $colorValor, $colorIcono, $icono];
                    }
                @endphp
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ($tarjetas as [$etiqueta, $valor, $colorValor, $colorIcono, $icono])
                        <div class="bg-white shadow-sm rounded-xl p-5 border border-gray-200 flex items-center gap-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg ring-1 ring-inset {{ $colorIcono }}">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icono }}"/></svg>
                            </span>
                            <div class="min-w-0">
                                <p class="text-3xl font-bold tabular-nums {{ $colorValor }}">{{ $valor }}</p>
                                <p class="text-xs font-medium text-gray-500 uppercase tracking-wide truncate">{{ $etiqueta }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Bloques por modalidad --}}
                @forelse ($bloques as $bloque)
                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-semibold text-gray-900">{{ $bloque['modalidad'] }}</h3>
                            <span class="text-xs text-gray-400">({{ $bloque['total'] }} registradas)</span>
                        </div>

                        @if ($bloque['esPlanNacional'])
                            {{-- Plan Nacional: tabla simple por sección --}}
                            @if (count($bloque['porSeccionPN']) > 0)
                                <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nivel</th>
                                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sección</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Matriculados</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            @foreach ($bloque['porSeccionPN'] as $fila)
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $fila['nivel'] }}</td>
                                                    <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $fila['seccion'] }}</td>
                                                    <td class="px-4 py-3 text-center text-sm font-bold text-blue-700">{{ $fila['matriculados'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="bg-gray-50 border-t border-gray-200">
                                            <tr>
                                                <td colspan="2" class="px-4 py-3 text-sm font-semibold text-gray-700">Total</td>
                                                <td class="px-4 py-3 text-center text-sm font-bold text-gray-900">{{ collect($bloque['porSeccionPN'])->sum('matriculados') }}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            @endif

                        @elseif ($bloque['esDiurna'])
                            @if (count($bloque['porSeccion']) > 0)
                                <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nivel</th>
                                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sección</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-blue-600 uppercase">Grupo A</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-blue-600 uppercase">Taller A</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-blue-600 uppercase">Cupo A</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-purple-600 uppercase">Grupo B</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-purple-600 uppercase">Taller B</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-purple-600 uppercase">Cupo B</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            @foreach ($bloque['porSeccion'] as $fila)
                                                @php
                                                    $llenaA = $fila['cupo_a'] > 0 && $fila['matricula_a'] >= $fila['cupo_a'];
                                                    $llenaB = $fila['cupo_b'] > 0 && $fila['matricula_b'] >= $fila['cupo_b'];
                                                    $pctA = $fila['cupo_a'] > 0 ? round(($fila['matricula_a'] / $fila['cupo_a']) * 100) : 0;
                                                    $pctB = $fila['cupo_b'] > 0 ? round(($fila['matricula_b'] / $fila['cupo_b']) * 100) : 0;
                                                @endphp
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $fila['nivel'] }}</td>
                                                    <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $fila['seccion'] }}</td>
                                                    <td class="px-4 py-3 text-center">
                                                        <span class="text-sm font-bold {{ $llenaA ? 'text-red-600' : 'text-blue-700' }}">{{ $fila['matricula_a'] }}</span>
                                                    </td>
                                                    <td class="px-4 py-3 text-center text-xs text-gray-500">{{ $fila['taller_a'] }}</td>
                                                    <td class="px-4 py-3 text-center">
                                                        <span class="text-xs {{ $llenaA ? 'text-red-600 font-semibold' : 'text-gray-500' }}">
                                                            {{ $fila['matricula_a'] }}/{{ $fila['cupo_a'] }} @if ($llenaA) 🔴 @endif
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 text-center">
                                                        <span class="text-sm font-bold {{ $llenaB ? 'text-red-600' : 'text-purple-700' }}">{{ $fila['matricula_b'] }}</span>
                                                    </td>
                                                    <td class="px-4 py-3 text-center text-xs text-gray-500">{{ $fila['taller_b'] }}</td>
                                                    <td class="px-4 py-3 text-center">
                                                        <span class="text-xs {{ $llenaB ? 'text-red-600 font-semibold' : 'text-gray-500' }}">
                                                            {{ $fila['matricula_b'] }}/{{ $fila['cupo_b'] }} @if ($llenaB) 🔴 @endif
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 text-center">
                                                        <span class="text-sm font-bold text-gray-900">{{ $fila['total'] }}</span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="bg-gray-50 border-t border-gray-200">
                                            <tr>
                                                <td colspan="2" class="px-4 py-3 text-sm font-semibold text-gray-700">Total general</td>
                                                <td class="px-4 py-3 text-center text-sm font-bold text-blue-700">{{ collect($bloque['porSeccion'])->sum('matricula_a') }}</td>
                                                <td colspan="2" class="px-4 py-3 text-center text-xs text-gray-400">Grupo A</td>
                                                <td class="px-4 py-3 text-center text-sm font-bold text-purple-700">{{ collect($bloque['porSeccion'])->sum('matricula_b') }}</td>
                                                <td colspan="2" class="px-4 py-3 text-center text-xs text-gray-400">Grupo B</td>
                                                <td class="px-4 py-3 text-center text-sm font-bold text-gray-900">{{ collect($bloque['porSeccion'])->sum('total') }}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            @endif
                        @endif

                        {{-- Nocturna y especialidades técnicas de Diurna (10°-12°) --}}
                        @if (!$bloque['esPlanNacional'])
                            @if (count($bloque['porCarrera']) > 0)
                                <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nivel</th>
                                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Carrera técnica</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Matriculados</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Capacidad</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Disponibles</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Progreso</th>
                                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Estado</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            @foreach ($bloque['porCarrera'] as $fila)
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $fila['nivel'] }}</td>
                                                    <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $fila['carrera'] }}</td>
                                                    <td class="px-4 py-3 text-center text-sm font-bold {{ $fila['llena'] ? 'text-red-600' : 'text-blue-700' }}">
                                                        {{ $fila['matriculados'] }}
                                                    </td>
                                                    <td class="px-4 py-3 text-center text-sm text-gray-600">{{ $fila['capacidad'] }}</td>
                                                    <td class="px-4 py-3 text-center text-sm {{ $fila['disponibles'] === 0 ? 'text-red-600 font-bold' : 'text-green-600' }}">
                                                        {{ $fila['disponibles'] }}
                                                    </td>
                                                    <td class="px-4 py-3 text-center">
                                                        <div class="flex flex-col items-center gap-1">
                                                            <span class="text-xs text-gray-500">{{ $fila['porcentaje'] }}%</span>
                                                            <div class="w-24 h-2 bg-gray-200 rounded-full overflow-hidden">
                                                                <div class="h-full rounded-full {{ $fila['llena'] ? 'bg-red-500' : ($fila['porcentaje'] > 75 ? 'bg-yellow-500' : 'bg-blue-500') }}"
                                                                    style="width: {{ min($fila['porcentaje'], 100) }}%"></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3 text-center">
                                                        @if ($fila['llena'])
                                                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium bg-red-50 text-red-700 border border-red-200">🔴 Llena</span>
                                                        @elseif ($fila['porcentaje'] > 75)
                                                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium bg-yellow-50 text-yellow-700 border border-yellow-200">⚠️ Casi llena</span>
                                                        @else
                                                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700 border border-green-200">✓ Disponible</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot class="bg-gray-50 border-t border-gray-200">
                                            <tr>
                                                <td colspan="2" class="px-4 py-3 text-sm font-semibold text-gray-700">Total</td>
                                                <td class="px-4 py-3 text-center text-sm font-bold text-blue-700">{{ collect($bloque['porCarrera'])->sum('matriculados') }}</td>
                                                <td class="px-4 py-3 text-center text-sm font-bold text-gray-700">{{ collect($bloque['porCarrera'])->sum('capacidad') }}</td>
                                                <td class="px-4 py-3 text-center text-sm font-bold text-green-700">{{ collect($bloque['porCarrera'])->sum('disponibles') }}</td>
                                                <td colspan="2"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            @endif
                        @endif
                    </div>
                @empty
                    <div class="bg-white shadow-sm rounded-lg p-8 border border-gray-200 text-center">
                        <p class="text-sm text-gray-400">No hay prematrículas registradas para este período todavía.</p>
                    </div>
                @endforelse

                <div class="text-center">
                    <p class="text-xs text-gray-400">
                        La página se actualiza automáticamente cada 60 segundos.
                        <button onclick="location.reload()" class="text-blue-600 hover:underline ml-1">Actualizar ahora</button>
                    </p>
                </div>

            @else
                <div class="bg-white shadow-sm rounded-lg p-8 border border-gray-200 text-center">
                    <p class="text-sm text-gray-400">Seleccioná un período para ver las estadísticas.</p>
                </div>
            @endif

        </div>
    </div>

    <script>
        setTimeout(function() {
            location.reload();
        }, 60000);
    </script>
</x-app-layout>