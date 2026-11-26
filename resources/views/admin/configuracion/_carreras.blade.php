{{-- Carreras técnicas de un nivel (Nocturna, y especialidades de Diurna 10°-12°). Recibe $nivel. --}}
             <div class="p-4">
             <p class="text-xs font-medium text-gray-500 uppercase mb-3">Carreras técnicas</p>

                                @if ($nivel->carreras->count() > 0)
                                    <div class="space-y-2 mb-4">
                                        @foreach ($nivel->carreras as $carrera)
                                            <div class="flex items-center justify-between p-3 rounded-md border {{ $carrera->activa ? 'bg-blue-50 border-blue-100' : 'bg-gray-50 border-gray-200' }}">
                                                <div>
                                                    <p class="text-sm font-semibold text-gray-900">{{ $carrera->nombre }}</p>
                                                    <p class="text-xs text-gray-500 mt-0.5">
                                                        {{ $carrera->cuposOcupados() }} / {{ $carrera->capacidad }} cupos ocupados
                                                        @if ($carrera->estaLlena())
                                                            <span class="text-red-600 font-medium">— LLENA</span>
                                                        @endif
                                                    </p>
                                                </div>
                                                <div class="flex items-center gap-3">
                                                    {{-- Editar capacidad --}}
                                                    <form method="POST" action="{{ route('admin.configuracion.carrera.capacidad', $carrera) }}" class="flex gap-2 items-center">
                                                        @csrf
                                                        @method('PATCH')
                                                        <label class="text-xs text-gray-500">Cupos:</label>
                                                        <input type="number" name="capacidad" value="{{ $carrera->capacidad }}" min="1" max="500"
                                                            class="w-16 rounded border-gray-300 shadow-sm text-xs">
                                                        <button type="submit" class="text-xs bg-blue-600 hover:bg-blue-700 text-white px-2 py-1 rounded">
                                                            Guardar
                                                        </button>
                                                    </form>

                                                    {{-- Toggle activa --}}
                                                    <form method="POST" action="{{ route('admin.configuracion.carrera.toggle', $carrera) }}">
                                                        @csrf
                                                        <button type="submit" class="text-xs {{ $carrera->activa ? 'text-red-500 hover:text-red-700' : 'text-green-600 hover:text-green-800' }}">
                                                            {{ $carrera->activa ? 'Desactivar' : 'Activar' }}
                                                        </button>
                                                    </form>

                                                    {{-- Eliminar --}}
                                                    <form method="POST" action="{{ route('admin.configuracion.carrera.eliminar', $carrera) }}"
                                                        onsubmit="return confirm('¿Eliminar la carrera {{ addslashes($carrera->nombre) }}? Las matrículas de años anteriores quedarán sin carrera asignada. Si solo querés que no se ofrezca más, usá Desactivar.')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-xs text-red-500 hover:text-red-700">✕</button>
                                                    </form>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-sm text-gray-400 mb-4">No hay carreras configuradas para este nivel.</p>
                                @endif

                                {{-- Agregar carrera --}}
                                <form method="POST" action="{{ route('admin.configuracion.carrera') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                                    @csrf
                                    <input type="hidden" name="nivel_id" value="{{ $nivel->id }}">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 mb-1">Nombre de la carrera *</label>
                                        <input type="text" name="nombre" placeholder="ej. Contabilidad, Aduanas..." required
                                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 mb-1">Cupos *</label>
                                        <input type="number" name="capacidad" value="20" min="1" max="500" required
                                            class="w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500">
                                    </div>
                                    <div class="flex items-end">
                                        <button type="submit" class="w-full bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium px-4 py-2 rounded-md">
                                            Agregar carrera
                                        </button>
                                    </div>
                                </form>
                            </div>
