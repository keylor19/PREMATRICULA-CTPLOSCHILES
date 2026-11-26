<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0b2f61">

        <title>{{ $titulo ?? config('app.name', 'Laravel') }}</title>
        <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-ctp.jpg') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="min-h-screen lg:grid lg:grid-cols-2">

            {{-- Panel institucional (solo en pantallas grandes) --}}
            <aside class="relative hidden overflow-hidden bg-gradient-to-br from-brand-950 via-brand-900 to-emerald-900 lg:flex lg:flex-col lg:justify-between p-12 text-white">
                <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-white/5"></div>
                <div class="pointer-events-none absolute -bottom-32 -left-20 h-[28rem] w-[28rem] rounded-full bg-emerald-400/10"></div>

                <a href="/" class="relative flex items-center gap-3 text-sm font-semibold text-brand-100 hover:text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    Volver a la portada
                </a>

                <div class="relative">
                    <span class="inline-block rounded-full bg-white p-1.5 shadow-2xl ring-4 ring-white/20">
                        <x-application-logo :size="132" />
                    </span>
                    <h1 class="mt-8 text-4xl font-extrabold leading-tight">
                        Colegio Técnico Profesional<br>de Los Chiles
                    </h1>
                    <p class="mt-4 max-w-md text-lg text-brand-100">
                        {{ $subtitulo ?? 'Sistema institucional de matrícula estudiantil.' }}
                    </p>
                </div>

                <p class="relative text-sm italic text-brand-200">“Con esfuerzo vencerás” · Desde 1971</p>
            </aside>

            {{-- Formulario --}}
            <main class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-10 sm:px-6 lg:min-h-0">
                <div class="mb-8 text-center lg:hidden">
                    <a href="/" class="inline-block rounded-full bg-white p-1 shadow-lg ring-4 ring-brand-100">
                        <x-application-logo :size="88" />
                    </a>
                    <p class="mt-3 text-lg font-bold text-brand-900">CTP Los Chiles</p>
                </div>

                <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white px-6 py-8 shadow-lg sm:px-10">
                    {{ $slot }}
                </div>

                <p class="mt-8 text-xs text-slate-400">© {{ now()->year }} Colegio Técnico Profesional de Los Chiles</p>
            </main>
        </div>
    </body>
</html>
