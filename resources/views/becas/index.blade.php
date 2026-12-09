<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 leading-tight">
            Formularios de Beca
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700 flex items-center justify-between gap-4">
                    <span>{{ session('success') }}</span>
                    @if (session('pdf_solicitud'))
                        <a href="{{ route('becas.pdf', session('pdf_solicitud')) }}"
                            class="shrink-0 bg-green-700 hover:bg-green-800 text-white text-xs font-medium px-3 py-2 rounded-md">
                            Descargar PDF para firmar
                        </a>
                    @endif
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">{{ session('error') }}</div>
            @endif

            @if (!$periodo)
                <div class="bg-white shadow-sm rounded-lg p-8 border border-gray-200 text-center">
                    <h3 class="text-base font-semibold text-gray-900 mb-2">No hay un período de matrícula activo</h3>
                    <p class="text-sm text-gray-500">Las solicitudes de beca se registran sobre la matrícula del período activo.</p>
                </div>
            @else
                {{-- Buscar estudiante --}}
                <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                    <h3 class="text-base font-semibold text-gray-900 mb-1">Nueva solicitud</h3>
                    <p class="text-xs text-gray-500 mb-4">
                        Digitá la cédula de un estudiante matriculado en <strong>{{ $periodo->nombre }}</strong>.
                        Sus datos y los del encargado se cargan desde la matrícula.
                    </p>

                    <form method="GET" action="{{ route('becas.buscar') }}" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach (\App\Models\SolicitudBeca::TIPOS as $valor => $etiqueta)
                                <label class="flex items-center gap-3 p-3 rounded-lg border border-gray-200 cursor-pointer has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                                    <input type="radio" name="tipo" value="{{ $valor }}" required
                                        @checked(old('tipo', $tipo ?? 'transporte') === $valor)
                                        class="text-blue-600 focus:ring-blue-500">
                                    <span class="text-sm font-medium text-gray-800">{{ $etiqueta }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3">
                            <input type="text" name="cedula" value="{{ old('cedula') }}" required autofocus
                                placeholder="Cédula del estudiante"
                                class="flex-1 rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                            <button type="submit"
                                class="bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium px-5 py-2 rounded-md">
                                Buscar y llenar
                            </button>
                        </div>
                        @error('cedula')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </form>
                </div>

                {{-- Lista en Excel por modalidad y tipo de beca --}}
                <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                    <h3 class="text-base font-semibold text-gray-900 mb-1">Descargar lista en Excel</h3>
                    <p class="text-xs text-gray-500 mb-4">
                        Lista de estudiantes con beca de {{ $periodo->nombre }}, ordenada por nivel, sección y apellido.
                        Con "Transporte y comedor" sale una hoja para cada uno.
                    </p>
                    <form method="GET" action="{{ route('becas.exportar') }}" class="flex flex-col sm:flex-row gap-3">
                        <select name="modalidad_id" class="flex-1 rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Todas las modalidades</option>
                            @foreach ($modalidades as $modalidad)
                                <option value="{{ $modalidad->id }}">{{ $modalidad->nombre }}</option>
                            @endforeach
                        </select>
                        <select name="tipo" class="flex-1 rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Transporte y comedor</option>
                            @foreach (\App\Models\SolicitudBeca::TIPOS as $valor => $etiqueta)
                                <option value="{{ $valor }}">Solo {{ mb_strtolower($etiqueta) }}</option>
                            @endforeach
                        </select>
                        <button type="submit"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-2 rounded-md whitespace-nowrap">
                            Descargar Excel
                        </button>
                    </form>
                </div>

                {{-- Solicitudes del período --}}
                <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
                    <div class="p-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-base font-semibold text-gray-900">Solicitudes de {{ $periodo->nombre }}</h3>
                        <div class="flex gap-2 text-xs">
                            <a href="{{ route('becas.index') }}"
                                class="px-3 py-1 rounded-full border {{ !$tipo ? 'bg-blue-700 text-white border-blue-700' : 'text-gray-600 border-gray-300' }}">Todas</a>
                            @foreach (\App\Models\SolicitudBeca::TIPOS as $valor => $etiqueta)
                                <a href="{{ route('becas.index', ['tipo' => $valor]) }}"
                                    class="px-3 py-1 rounded-full border {{ $tipo === $valor ? 'bg-blue-700 text-white border-blue-700' : 'text-gray-600 border-gray-300' }}">{{ ucfirst($valor) }}</a>
                            @endforeach
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Estudiante</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Grado</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Beca</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Registrada por</th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($solicitudes as $solicitud)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 text-sm">
                                            <div class="text-gray-900">{{ $solicitud->estudiante->nombre }} {{ $solicitud->estudiante->apellido }}</div>
                                            <div class="text-xs text-gray-500">{{ $solicitud->estudiante->cedula }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600">
                                            {{ $solicitud->prematricula?->seccion?->nombre ?? $solicitud->prematricula?->nivel?->nombre ?? '—' }}
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium {{ $solicitud->tipo === 'transporte' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-orange-50 text-orange-700 border border-orange-200' }}">
                                                {{ ucfirst($solicitud->tipo) }}
                                            </span>
                                            @if ($solicitud->ratificacion)
                                                <span class="ml-1 text-xs text-gray-500">(ratificación)</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-500">
                                            {{ $solicitud->user->name ?? '—' }}
                                            <div class="text-xs text-gray-400">{{ $solicitud->updated_at->format('d/m/Y') }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                            <a href="{{ route('becas.formulario', [$solicitud->tipo, $solicitud->estudiante]) }}"
                                                class="text-xs text-blue-600 hover:text-blue-800 font-medium">Editar</a>
                                            <a href="{{ route('becas.pdf', $solicitud) }}"
                                                class="text-xs text-emerald-600 hover:text-emerald-800 font-medium">PDF</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-400">
                                            Todavía no hay solicitudes en este período.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
