@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full rounded-md px-3 py-2 text-start text-base font-medium text-white bg-white/15 ring-1 ring-inset ring-white/20 focus:outline-none'
            : 'block w-full rounded-md px-3 py-2 text-start text-base font-medium text-brand-100 hover:text-white hover:bg-white/10 focus:outline-none focus:bg-white/10';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
