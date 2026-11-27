@php
    // Las páginas de becas usan su propio login (guard "becas"): el menú
    // muestra solo becas y "Cerrar sesión" cierra únicamente ese login.
    $soloBecas = request()->routeIs('becas.*');
    $rutaSalir = $soloBecas ? route('becas.logout') : route('logout');
    $usuario   = Auth::user();
    $esAdmin   = !$soloBecas && $usuario->esAdmin();
    $rolTexto  = $soloBecas ? 'Formularios de Beca' : $usuario->tipoCuenta();

    // Iniciales para el avatar (máximo dos letras).
    $iniciales = collect(preg_split('/\s+/', trim($usuario->name)))
        ->filter()->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
        ->implode('');

    if ($esAdmin) {
        $enlaces = [
            ['Dashboard', route('admin.dashboard'), request()->routeIs('admin.dashboard')],
            ['Matricular', route('prematricula.index'), request()->routeIs('prematricula.*')],
            ['Matrículas', route('admin.prematriculas.index'), request()->routeIs('admin.prematriculas.*')],
            ['Configuración', route('admin.configuracion.index'), request()->routeIs('admin.configuracion.*')],
            ['Períodos', route('admin.periodos.index'), request()->routeIs('admin.periodos.*')],
            ['Modalidades', route('admin.modalidades.index'), request()->routeIs('admin.modalidades.*')],
            ['Usuarios', route('admin.docentes.index'), request()->routeIs('admin.docentes.*')],
        ];
    } elseif (!$soloBecas && $usuario->esAuxiliar()) {
        $enlaces = [
            ['Matricular', route('prematricula.index'), request()->routeIs('prematricula.*')],
            ['Matrículas', route('admin.prematriculas.index'), request()->routeIs('admin.prematriculas.*')],
        ];
    } elseif (!$soloBecas) {
        $enlaces = [
            ['Mis matrículas', route('prematricula.index'), request()->routeIs('prematricula.index', 'prematricula.create', 'prematricula.store')],
            ['Ratificar matrículas', route('prematricula.ratificar.index'), request()->routeIs('prematricula.ratificar.*')],
        ];
    } else {
        $enlaces = [
            ['Solicitudes de beca', route('becas.index'), request()->routeIs('becas.*')],
        ];
    }
@endphp
<nav x-data="{ open: false }" class="relative z-30 bg-gradient-to-r from-brand-950 via-brand-900 to-brand-800 text-white shadow-md">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center gap-6 min-w-0">
                <a href="{{ $soloBecas ? route('becas.index') : route('dashboard') }}" class="flex items-center gap-3 shrink-0 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                    <span class="rounded-full bg-white p-0.5 shadow ring-2 ring-white/30">
                        <x-application-logo :size="38" class="block" />
                    </span>
                    <span class="leading-tight {{ $esAdmin ? 'hidden xl:block' : 'hidden sm:block' }}">
                        <span class="block text-sm font-bold tracking-wide">CTP Los Chiles</span>
                        <span class="block text-[11px] font-medium uppercase tracking-wider text-brand-200">
                            {{ $soloBecas ? 'Formularios de beca' : 'Sistema de matrícula' }}
                        </span>
                    </span>
                </a>

                <div class="hidden lg:flex items-center gap-1">
                    @foreach ($enlaces as [$texto, $url, $activo])
                        <x-nav-link :href="$url" :active="$activo">{{ $texto }}</x-nav-link>
                    @endforeach
                </div>
            </div>

            <div class="hidden lg:flex lg:items-center lg:ms-6">
                <x-dropdown align="right" width="w-60">
                    <x-slot name="trigger">
                        <button class="flex items-center gap-2 rounded-full py-1 ps-1 pe-3 text-sm font-medium text-white hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500 text-xs font-bold text-white ring-2 ring-white/30">{{ $iniciales }}</span>
                            <span class="max-w-[10rem] truncate">{{ $usuario->name }}</span>
                            <svg class="h-4 w-4 text-brand-200" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <div class="border-b border-slate-100 px-4 py-3">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $usuario->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $usuario->email }}</p>
                            <span class="mt-2 inline-flex rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700 ring-1 ring-inset ring-brand-100">{{ $rolTexto }}</span>
                        </div>
                        @unless ($soloBecas)
                            <x-dropdown-link :href="route('profile.edit')">
                                Mi perfil
                            </x-dropdown-link>
                        @endunless
                        <form method="POST" action="{{ $rutaSalir }}">
                            @csrf
                            <x-dropdown-link :href="$rutaSalir" class="text-red-600 hover:!text-red-700"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                                Cerrar sesión
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center lg:hidden">
                <button @click="open = ! open" :aria-expanded="open.toString()" aria-label="Abrir menú"
                    class="inline-flex items-center justify-center p-2 rounded-md text-brand-100 hover:text-white hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div x-cloak x-show="open" x-transition.opacity class="lg:hidden border-t border-white/10">
        <div class="space-y-1 px-4 pt-3 pb-3">
            @foreach ($enlaces as [$texto, $url, $activo])
                <x-responsive-nav-link :href="$url" :active="$activo">{{ $texto }}</x-responsive-nav-link>
            @endforeach
        </div>

        <div class="border-t border-white/10 px-4 pt-4 pb-3">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-500 text-sm font-bold text-white ring-2 ring-white/30">{{ $iniciales }}</span>
                <div class="min-w-0">
                    <div class="truncate font-semibold text-white">{{ $usuario->name }}</div>
                    <div class="truncate text-sm text-brand-200">{{ $usuario->email }}</div>
                    <div class="text-xs text-brand-300">{{ $rolTexto }}</div>
                </div>
            </div>
            <div class="mt-3 space-y-1">
                @unless ($soloBecas)
                    <x-responsive-nav-link :href="route('profile.edit')">
                        Mi perfil
                    </x-responsive-nav-link>
                @endunless
                <form method="POST" action="{{ $rutaSalir }}">
                    @csrf
                    <x-responsive-nav-link :href="$rutaSalir"
                        onclick="event.preventDefault(); this.closest('form').submit();">
                        Cerrar sesión
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
