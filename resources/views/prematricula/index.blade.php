<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-bold text-2xl text-gray-900 leading-tight">
                Mis Matrículas
            </h2>
            <div class="flex items-center gap-3">
                @if (isset($pendientesRatificar) && $pendientesRatificar > 0)
                    <a href="{{ route('prematricula.ratificar.index') }}"
                        class="inline-block bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-4 py-2 rounded-md text-sm">
                        Ratificar matrículas ({{ $pendientesRatificar }})
                    </a>
                @endif
                @if ($periodo && $periodo->estaAbierto())
                    <a href="{{ route('prematricula.create') }}"
                        class="inline-block bg-blue-700 hover:bg-blue-800 text-white font-medium px-4 py-2 rounded-md text-sm">
                        + Nueva Matrícula
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
    <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
        {{ session('error') }}
    </div>
@endif

            @if (session('info'))
                <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg text-sm text-blue-700">
                    {{ session('info') }}
                </div>
            @endif

            @if (!$periodo || !$periodo->estaAbierto())
                <div class="mb-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg text-sm text-yellow-700">
                    🔒 El período de prematrícula está cerrado actualmente.
                </div>
            @endif

            @if ($prematriculas->isEmpty())
                <div class="bg-white shadow-sm rounded-lg p-8 border border-gray-200 text-center">
                    <h3 class="text-base font-semibold text-gray-900 mb-2">No hay Matrículas registradas</h3>
                    <p class="text-sm text-gray-500 mb-6">Completá el formulario para registrar una Matrícula.</p>
                    @if ($periodo && $periodo->estaAbierto())
                        <a href="{{ route('prematricula.create') }}"
                            class="inline-block bg-blue-700 hover:bg-blue-800 text-white font-medium px-6 py-2.5 rounded-md text-sm">
                            Iniciar Matrícula
                        </a>
                    @endif
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($prematriculas as $prematricula)
                        <div class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
                            <div class="flex flex-wrap items-start justify-between gap-4 px-6 pt-5 pb-4 border-b border-gray-100">
                                <div class="flex items-center gap-4">
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-blue-50 text-base font-bold text-blue-700 ring-1 ring-blue-100">
                                        {{ mb_strtoupper(mb_substr($prematricula->estudiante->nombre, 0, 1) . mb_substr($prematricula->estudiante->apellido, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="text-base font-semibold text-gray-900">{{ $prematricula->estudiante->nombre }} {{ $prematricula->estudiante->apellido }}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                            <span class="font-mono font-semibold text-gray-500">{{ $prematricula->codigo }}</span>
                                            @if ($prematricula->modalidad)
                                                <span class="inline-flex px-2 py-0.5 rounded-full font-medium bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-100">
                                                    {{ $prematricula->modalidad->nombre }}
                                                </span>
                                            @endif
                                            @if ($prematricula->estado === 'pendiente')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Pendiente de revisión
                                                </span>
                                            @elseif ($prematricula->estado === 'aprobada')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Aprobada
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-medium bg-red-50 text-red-700 ring-1 ring-inset ring-red-200">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span> Rechazada
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('prematricula.pdf', $prematricula) }}"
                                        class="inline-flex items-center gap-1.5 rounded-md border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 shadow-sm hover:bg-blue-50">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        Descargar PDF
                                    </a>
                                    <form method="POST" action="{{ route('prematricula.reenviarCorreo', $prematricula) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-md border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-700 shadow-sm hover:bg-emerald-50">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                            Reenviar correo
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div class="px-6 py-5">
                            <dl class="grid grid-cols-2 md:grid-cols-3 gap-x-6 gap-y-4 text-sm">
                                <div>
                                    <dt class="text-gray-400">Cédula</dt>
                                    <dd class="text-gray-900 font-medium">{{ $prematricula->estudiante->cedula }}</dd>
                                </div>
                                <div>
                                    <dt class="text-gray-400">Nivel</dt>
                                    <dd class="text-gray-900 font-medium">{{ $prematricula->nivel->nombre ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-gray-400">Sección</dt>
                                    <dd class="text-gray-900 font-medium">{{ $prematricula->seccion->nombre ?? ($prematricula->carrera ? 'Por asignar' : 'Sin preferencia') }}</dd>
                                </div>
                                <div>
                                    @if ($prematricula->carrera)
                                        <dt class="text-gray-400">Especialidad / carrera técnica</dt>
                                        <dd class="text-gray-900 font-medium">{{ $prematricula->carrera->nombre }}</dd>
                                    @else
                                        <dt class="text-gray-400">Grupo de taller</dt>
                                        <dd class="text-gray-900 font-medium">{{ $prematricula->grupo_taller ? 'Grupo ' . $prematricula->grupo_taller : '—' }}</dd>
                                    @endif
                                </div>
                                <div>
                                    <dt class="text-gray-400">Período</dt>
                                    <dd class="text-gray-900 font-medium">{{ $prematricula->periodo->nombre ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-gray-400">Fecha</dt>
                                    <dd class="text-gray-900 font-medium">{{ $prematricula->created_at->format('d/m/Y') }}</dd>
                                </div>
                            </dl>

                            @if ($prematricula->nota_admin)
                                <div class="mt-4 p-3 bg-gray-50 rounded-md border border-gray-200">
                                    <p class="text-xs text-gray-400 mb-1">Nota de la institución</p>
                                    <p class="text-sm text-gray-700">{{ $prematricula->nota_admin }}</p>
                                </div>
                            @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>