@props(['size' => 36])
{{-- Tamaño en línea para no depender de que Tailwind haya compilado una clase de alto/ancho. --}}
<img src="{{ asset('images/logo-ctp.jpg') }}" alt="Escudo CTP Los Chiles"
    style="width: {{ $size }}px; height: {{ $size }}px; object-fit: contain; border-radius: 9999px;"
    {{ $attributes }}>
