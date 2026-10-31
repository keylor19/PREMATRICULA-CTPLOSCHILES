@php
    // Las páginas de becas usan su propio login (guard "becas"): el menú
    // muestra solo becas y "Cerrar sesión" cierra únicamente ese login.
    $soloBecas = request()->routeIs('becas.*');
    $rutaSalir = $soloBecas ? route('becas.logout') : route('logout');
@endphp
<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ $soloBecas ? route('becas.index') : route('dashboard') }}">
                        <x-application-logo class="block" />
                    </a>
                </div>
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    @if (!$soloBecas && Auth::user()->esAdmin())
                        <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                            Dashboard
                        </x-nav-link>
                        <x-nav-link :href="route('prematricula.index')" :active="request()->routeIs('prematricula.*') && !request()->routeIs('admin.*')">
                            Matricular
                        </x-nav-link>
                        <x-nav-link :href="route('admin.prematriculas.index')" :active="request()->routeIs('admin.prematriculas.*')">
                            Matrículas realizadas
                        </x-nav-link>
                        <x-nav-link :href="route('admin.configuracion.index')" :active="request()->routeIs('admin.configuracion.*')">
                            Configuración
                        </x-nav-link>
                        <x-nav-link :href="route('admin.periodos.index')" :active="request()->routeIs('admin.periodos.*')">
                            Períodos
                        </x-nav-link>
                        <x-nav-link :href="route('admin.modalidades.index')" :active="request()->routeIs('admin.modalidades.*')">
                            Modalidades
                        </x-nav-link>
                        <x-nav-link :href="route('admin.docentes.index')" :active="request()->routeIs('admin.docentes.*')">
                            Usuarios
                        </x-nav-link>
                    @elseif (!$soloBecas)
                        <x-nav-link :href="route('prematricula.index')" :active="request()->routeIs('prematricula.index') || request()->routeIs('prematricula.create') || request()->routeIs('prematricula.store')">
                            Matrícula
                        </x-nav-link>
                        <x-nav-link :href="route('prematricula.ratificar.index')" :active="request()->routeIs('prematricula.ratificar.*')">
                            Ratificar matrículas
                        </x-nav-link>
                    @endif
                    @if ($soloBecas)
                        <x-nav-link :href="route('becas.index')" :active="request()->routeIs('becas.*')">
                            Becas
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>
                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <div class="px-4 py-2 text-xs text-gray-400">
                            {{ $soloBecas ? 'Formularios de Beca' : (Auth::user()->esAdmin() ? 'Administrador' : 'Docente') }}
                        </div>
                        @unless ($soloBecas)
                            <x-dropdown-link :href="route('profile.edit')">
                                Perfil
                            </x-dropdown-link>
                        @endunless
                        <form method="POST" action="{{ $rutaSalir }}">
                            @csrf
                            <x-dropdown-link :href="$rutaSalir"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                                Cerrar sesión
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @if (!$soloBecas && Auth::user()->esAdmin())
                <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                    Dashboard
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('prematricula.index')" :active="request()->routeIs('prematricula.*') && !request()->routeIs('admin.*')">
                    Matricular
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.prematriculas.index')" :active="request()->routeIs('admin.prematriculas.*')">
                    Matrículas
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.configuracion.index')" :active="request()->routeIs('admin.configuracion.*')">
                    Configuración
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.periodos.index')" :active="request()->routeIs('admin.periodos.*')">
                    Períodos
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.modalidades.index')" :active="request()->routeIs('admin.modalidades.*')">
                    Modalidades
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.docentes.index')" :active="request()->routeIs('admin.docentes.*')">
                    Usuarios
                </x-responsive-nav-link>
            @elseif (!$soloBecas)
                <x-responsive-nav-link :href="route('prematricula.index')" :active="request()->routeIs('prematricula.*')">
                    Matrícula
                </x-responsive-nav-link>
            @endif
            @if ($soloBecas)
                <x-responsive-nav-link :href="route('becas.index')" :active="request()->routeIs('becas.*')">
                    Becas
                </x-responsive-nav-link>
            @endif
        </div>

        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                <div class="font-medium text-xs text-gray-400">{{ $soloBecas ? 'Formularios de Beca' : (Auth::user()->esAdmin() ? 'Administrador' : 'Docente') }}</div>
            </div>
            <div class="mt-3 space-y-1">
                @unless ($soloBecas)
                    <x-responsive-nav-link :href="route('profile.edit')">
                        Perfil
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