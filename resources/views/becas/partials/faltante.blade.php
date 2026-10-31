{{-- Campo que la matrícula no pidió (o quedó en blanco): se pide aquí y se guarda para la próxima vez. --}}
<div>
    <label for="{{ $campo }}" class="block text-xs font-medium text-amber-700 mb-1">{{ $etiqueta }} *</label>
    @if (($tipoCampo ?? 'text') === 'genero')
        <select name="{{ $campo }}" id="{{ $campo }}" required
            class="w-full rounded-md border-amber-300 bg-amber-50 shadow-sm text-sm focus:border-amber-500 focus:ring-amber-500">
            <option value="">Seleccionar</option>
            @foreach (['Masculino', 'Femenino'] as $opcion)
                <option value="{{ $opcion }}" @selected(old($campo) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    @else
        <input type="{{ $tipoCampo ?? 'text' }}" name="{{ $campo }}" id="{{ $campo }}" value="{{ old($campo) }}" required
            @if (($tipoCampo ?? 'text') === 'date') max="{{ now()->subDay()->toDateString() }}" @endif
            placeholder="{{ $placeholder ?? '' }}"
            class="w-full rounded-md border-amber-300 bg-amber-50 shadow-sm text-sm focus:border-amber-500 focus:ring-amber-500">
    @endif
    @error($campo)
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
