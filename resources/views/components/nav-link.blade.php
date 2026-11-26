@props(['active'])

{{-- Enlace de la barra superior (fondo azul institucional). --}}
<a {{ $attributes->merge(['class' => 'nav-pill' . (($active ?? false) ? ' nav-pill-activo' : '')]) }}
    @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
