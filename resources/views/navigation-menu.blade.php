<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-mark class="block h-9 w-auto" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')">
                        {{ __('Inicio') }}
                    </x-nav-link>
                    @can('viewer.dashboard')
                        <x-nav-link href="{{ route('result.dashboard') }}" :active="request()->routeIs('result.dashboard')">
                            {{ __('RESULTADOS GENERALES') }}
                        </x-nav-link>
                    @endcan
                    @can('viewer.dashboard')
                        <x-nav-link href="{{ route('municipality.dashboard') }}" :active="request()->routeIs('municipality.dashboard')">
                            {{ __('RESULTADOS POR MUNICIPIO') }}
                        </x-nav-link>
                    @endcan
                    {{-- Reportes --}}
                    <div class="inline-flex items-center">
                        <x-dropdown align="left" width="56">
                            <x-slot name="trigger">
                                <button type="button"
                                    class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('reports.*') ? 'border-indigo-400 text-gray-900 focus:border-indigo-700' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 focus:text-gray-700 focus:border-gray-300' }} text-sm font-medium leading-5 focus:outline-none transition duration-150 ease-in-out">
                                    {{ __('REPORTES') }}
                                    <svg class="ms-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <x-dropdown-link href="{{ route('reports.realtime') }}">
                                    {{ __('REPORTE GOBERNACION') }}
                                </x-dropdown-link>
                                <x-dropdown-link href="{{ route('reports.alcaldias') }}">
                                    {{ __('REPORTE ALCALDIAS') }}
                                </x-dropdown-link>
                                <x-dropdown-link href="{{ route('reports.asambleistas') }}">
                                    {{ __('REPORTE ASAMBLEISTAS') }}
                                </x-dropdown-link>
                                <x-dropdown-link href="{{ route('reports.concejales') }}">
                                    {{ __('REPORTE CONCEJALES') }}
                                </x-dropdown-link>
                            </x-slot>
                        </x-dropdown>
                    </div>
                    @can('charger.dashboard')
                        <x-nav-link href="{{ route('electoral-record-image.dashboard') }}" :active="request()->routeIs('electoral-record-image.dashboard')">
                            {{ __('CARGAR') }}
                        </x-nav-link>
                    @endcan
                    @can('operator.dashboard')
                        <x-nav-link href="{{ route('electoral-record-operator.dashboard') }}" :active="request()->routeIs('electoral-record-operator.dashboard')">
                            {{ __('LLENAR') }}
                        </x-nav-link>
                    @endcan
                    @can('checker.dashboard')
                        <x-nav-link href="{{ route('electoral-record-checker.dashboard') }}" :active="request()->routeIs('electoral-record-checker.dashboard')">
                            {{ __('VERIFICAR') }}
                        </x-nav-link>
                    @endcan
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <!-- Teams Dropdown -->
                @if (Laravel\Jetstream\Jetstream::hasTeamFeatures())
                    <div class="ms-3 relative">
                        <x-dropdown align="right" width="60">
                            <x-slot name="trigger">
                                <span class="inline-flex rounded-md">
                                    <button type="button"
                                        class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none focus:bg-gray-50 active:bg-gray-50 transition ease-in-out duration-150">
                                        {{ Auth::user()->currentTeam->name }}

                                        <svg class="ms-2 -me-0.5 h-4 w-4" xmlns="http://www.w3.org/2000/svg"
                                            fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M8.25 15L12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9" />
                                        </svg>
                                    </button>
                                </span>
                            </x-slot>

                            <x-slot name="content">
                                <div class="w-60">
                                    <!-- Team Management -->
                                    <div class="block px-4 py-2 text-xs text-gray-400">
                                        {{ __('Manage Team') }}
                                    </div>

                                    <!-- Team Settings -->
                                    <x-dropdown-link href="{{ route('teams.show', Auth::user()->currentTeam->id) }}">
                                        {{ __('Team Settings') }}
                                    </x-dropdown-link>

                                    @can('create', Laravel\Jetstream\Jetstream::newTeamModel())
                                        <x-dropdown-link href="{{ route('teams.create') }}">
                                            {{ __('Create New Team') }}
                                        </x-dropdown-link>
                                    @endcan

                                    <!-- Team Switcher -->
                                    @if (Auth::user()->allTeams()->count() > 1)
                                        <div class="border-t border-gray-200"></div>

                                        <div class="block px-4 py-2 text-xs text-gray-400">
                                            {{ __('Switch Teams') }}
                                        </div>

                                        @foreach (Auth::user()->allTeams() as $team)
                                            <x-switchable-team :team="$team" />
                                        @endforeach
                                    @endif
                                </div>
                            </x-slot>
                        </x-dropdown>
                    </div>
                @endif

                <!-- Settings Dropdown -->
                <div class="ms-3 relative">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                                <button
                                    class="flex text-sm border-2 border-transparent rounded-full focus:outline-none focus:border-gray-300 transition">
                                    <img class="h-8 w-8 rounded-full object-cover"
                                        src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" />
                                </button>
                            @else
                                <span class="inline-flex rounded-md">
                                    <button type="button"
                                        class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none focus:bg-gray-50 active:bg-gray-50 transition ease-in-out duration-150">
                                        {{ Auth::user()->name }}

                                        <svg class="ms-2 -me-0.5 h-4 w-4" xmlns="http://www.w3.org/2000/svg"
                                            fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>
                                </span>
                            @endif
                        </x-slot>

                        <x-slot name="content">
                            <!-- Account Management -->
                            <div class="block px-4 py-2 text-xs text-gray-400">
                                {{ __('Manage Account') }}
                            </div>

                            <x-dropdown-link href="{{ route('profile.show') }}">
                                {{ __('Mi perfil') }}
                            </x-dropdown-link>

                            @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                                <x-dropdown-link href="{{ route('api-tokens.index') }}">
                                    {{ __('API Tokens') }}
                                </x-dropdown-link>
                            @endif

                            @can('user.dashboard')

                               
                                <div class="border-t border-gray-200"></div>

                                <x-dropdown-link  href="{{ route('precincts.import') }}
                                " class="...">Importar recintos (Excel)
                                </x-dropdown-link>

                                <x-dropdown-link href="{{ route('geo.map') }}">
                                    {{ __('Mapa Geoespacial') }}
                                </x-dropdown-link>
                                
                                <x-dropdown-link href="{{ route('admin.precincts') }}">
                                    {{ __('Recintos Electorales') }}
                                </x-dropdown-link>

                                <x-dropdown-link href="{{ route('admin.coords') }}">
                                    {{ __('Extractor de Coordenadas') }}
                                </x-dropdown-link>

                                <div class="border-t border-gray-200"></div>
                                <x-dropdown-link href="{{ route('user.dashboard') }}">
                                    {{ __('Gestión de Usuarios') }}
                                </x-dropdown-link>

                                <x-nav-link :href="route('admin.tables.bulk')" :active="request()->routeIs('admin.tables.bulk')">
                                    {{ __('Liberar Mesas') }}
                                </x-nav-link>
                            @endcan
                            <div class="border-t border-gray-200"></div>

                            <!-- Authentication -->
                            <form method="POST" action="{{ route('logout') }}" x-data>
                                @csrf

                                <x-dropdown-link href="{{ route('logout') }}" @click.prevent="$root.submit();">
                                    {{ __('Cerrar sesión') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open"
                    class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{ 'hidden': open, 'inline-flex': !open }" class="inline-flex"
                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{ 'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{ 'block': open, 'hidden': !open }" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')">
                {{ __('Inicio') }}
            </x-responsive-nav-link>
        </div>
        @can('viewer.dashboard')
            <div class="pt-2 pb-3 space-y-1">
                <x-responsive-nav-link href="{{ route('result.dashboard') }}" :active="request()->routeIs('result.dashboard')">
                    {{ __('RESULTADOS GENERALES') }}
                </x-responsive-nav-link>
            </div>
        @endcan
        @can('viewer.dashboard')
            <div class="pt-2 pb-3 space-y-1">
                <x-responsive-nav-link href="{{ route('municipality.dashboard') }}" :active="request()->routeIs('municipality.dashboard')">
                    {{ __('RESULTADOS POR MUNICIPIO') }}
                </x-responsive-nav-link>
            </div>
        @endcan
        {{-- Reportes responsive --}}
            <div class="px-4 pt-2 pb-1 text-xs font-semibold text-gray-500">
                {{ __('REPORTES') }}
            </div>
            <div class="pb-3 space-y-1">
                <x-responsive-nav-link class="ps-6" href="{{ route('reports.realtime') }}" :active="request()->routeIs('reports.realtime')">
                    {{ __('REPORTE TIEMPO REAL') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link class="ps-6" href="{{ route('reports.alcaldias') }}" :active="request()->routeIs('reports.alcaldias')">
                    {{ __('REPORTE ALCALDIAS') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link class="ps-6" href="{{ route('reports.asambleistas') }}" :active="request()->routeIs('reports.asambleistas')">
                    {{ __('REPORTE ASAMBLEISTAS') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link class="ps-6" href="{{ route('reports.concejales') }}" :active="request()->routeIs('reports.concejales')">
                    {{ __('REPORTE CONCEJALES') }}
                </x-responsive-nav-link>
            </div>
            
        @can('charger.dashboard')
            <div class="pt-2 pb-3 space-y-1">
                <x-responsive-nav-link href="{{ route('electoral-record-image.dashboard') }}" :active="request()->routeIs('electoral-record-image.dashboard')">
                    {{ __('CARGAR') }}
                </x-responsive-nav-link>
            </div>
        @endcan
        @can('operator.dashboard')
            <div class="pt-2 pb-3 space-y-1">
                <x-responsive-nav-link href="{{ route('electoral-record-operator.dashboard') }}" :active="request()->routeIs('electoral-record-operator.dashboard')">
                    {{ __('LLENAR') }}
                </x-responsive-nav-link>
            </div>
        @endcan
        @can('checker.dashboard')
            <div class="pt-2 pb-3 space-y-1">
                <x-responsive-nav-link href="{{ route('electoral-record-checker.dashboard') }}" :active="request()->routeIs('electoral-record-checker.dashboard')">
                    {{ __('VERIFICAR') }}
                </x-responsive-nav-link>
            </div>
        @endcan

                

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="flex items-center px-4">
                @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                    <div class="shrink-0 me-3">
                        <img class="h-10 w-10 rounded-full object-cover" src="{{ Auth::user()->profile_photo_url }}"
                            alt="{{ Auth::user()->name }}" />
                    </div>
                @endif

                <div>
                    <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                </div>
            </div>

                <div class="mt-3 space-y-1">
                    <!-- Account Management -->
                    <x-responsive-nav-link href="{{ route('profile.show') }}" :active="request()->routeIs('profile.show')">
                        {{ __('Mi perfil') }}
                    </x-responsive-nav-link>

                @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                    <x-responsive-nav-link href="{{ route('api-tokens.index') }}" :active="request()->routeIs('api-tokens.index')">
                        {{ __('API Tokens') }}
                    </x-responsive-nav-link>
                @endif

                @can('user.dashboard')
                    <x-responsive-nav-link href="{{ route('user.dashboard') }}" :active="request()->routeIs('user.dashboard')">
                        {{ __('GestiÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â³n de Usuarios') }}
                    </x-responsive-nav-link>
                @endcan

                <x-responsive-nav-link href="{{ route('geo.map') }}" :active="request()->routeIs('geo.map')">
                    {{ __('Mapa Geoespacial') }}
                </x-responsive-nav-link>

               
                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}" x-data>
                    @csrf

                    <x-responsive-nav-link href="{{ route('logout') }}" @click.prevent="$root.submit();">
                        {{ __('Cerrar sesiÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â³n') }}
                    </x-responsive-nav-link>
                </form>

                <!-- Team Management -->
                @if (Laravel\Jetstream\Jetstream::hasTeamFeatures())
                    <div class="border-t border-gray-200"></div>

                    <div class="block px-4 py-2 text-xs text-gray-400">
                        {{ __('Manage Team') }}
                    </div>

                    <!-- Team Settings -->
                    <x-responsive-nav-link href="{{ route('teams.show', Auth::user()->currentTeam->id) }}"
                        :active="request()->routeIs('teams.show')">
                        {{ __('Team Settings') }}
                    </x-responsive-nav-link>

                    @can('create', Laravel\Jetstream\Jetstream::newTeamModel())
                        <x-responsive-nav-link href="{{ route('teams.create') }}" :active="request()->routeIs('teams.create')">
                            {{ __('Create New Team') }}
                        </x-responsive-nav-link>
                    @endcan

                    <!-- Team Switcher -->
                    @if (Auth::user()->allTeams()->count() > 1)
                        <div class="border-t border-gray-200"></div>

                        <div class="block px-4 py-2 text-xs text-gray-400">
                            {{ __('Switch Teams') }}
                        </div>

                        @foreach (Auth::user()->allTeams() as $team)
                            <x-switchable-team :team="$team" component="responsive-nav-link" />
                        @endforeach
                    @endif
                @endif
            </div>
        </div>
    </div>
</nav>

