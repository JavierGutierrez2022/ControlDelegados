<x-app-layout>
    {{-- <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('') }}
        </h2>
    </x-slot> --}}
    <div
        class="hidden bg-transparent hover:bg-purple-500 text-purple-700 font-semibold hover:text-white py-2 px-4 border border-purple-500 hover:border-transparent rounded
        bg-transparent hover:bg-blue-500 text-blue-700 font-semibold hover:text-white py-2 px-4 border border-blue-500 hover:border-transparent rounded
        bg-transparent hover:bg-orange-500 text-orange-700 font-semibold hover:text-white py-2 px-4 border border-orange-500 hover:border-transparent rounded
        bg-transparent hover:bg-red-500 text-red-700 font-semibold hover:text-white py-2 px-4 border border-red-500 hover:border-transparent rounded">
    </div>
    <div class="fill-green-600"></div>
    <div class="fill-red-600"></div>
    <div class="fill-sky-600"></div>
    <div class="fill-yellow-600"></div>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
                <div class="p-6 lg:p-8 bg-white border-b border-gray-200">
                    <div class="grid grid-cols-2">
                        <div class="text-lg">
                            <span class="font-bold text-lg">Bienvenid@:</span> {{ Auth::user()->name }}<br />
                            <span class="font-bold text-lg">Rol del usuario:</span>
                            {{ Auth::user()->getRoleNames()[0] }}<br />
                            @switch(Auth::user()->getRoleNames()[0])
                                @case('charger')
                                @case('sysadmin')
                                    <span class="font-bold text-lg">Total de actas asignadas:</span>
                                    {{ array_sum(Auth::user()->electoralPrecincts->pluck('table')->toArray()) }}<br />
                                    <span class="font-bold text-lg">Total de actas cargadas:</span>
                                    {{ App\Models\ElectoralRecord::whereIn('table_id', App\Models\Table::whereIn('electoral_precinct_id', Auth::user()->electoralPrecincts->pluck('id'))->pluck('id')->toArray())->count() }}</span><br />
                                    <span class="font-bold text-lg">Total de actas pendientes:</span>
                                    {{ array_sum(Auth::user()->electoralPrecincts->pluck('table')->toArray()) - App\Models\ElectoralRecord::whereIn('table_id', App\Models\Table::whereIn('electoral_precinct_id', Auth::user()->electoralPrecincts->pluck('id'))->pluck('id')->toArray())->count() }}<br /><br />
                                @break

                                @case('operator')
                                @case('sysadmin')
                                    <span class="font-bold text-lg">Total de actas asignadas:</span>
                                    {{ array_sum(Auth::user()->electoralPrecincts->pluck('table')->toArray()) }}<br />
                                    <span class="font-bold text-lg">Total de actas llenas:</span>
                                    {{ App\Models\ElectoralRecord::whereIn('table_id', App\Models\Table::whereIn('electoral_precinct_id', Auth::user()->electoralPrecincts->pluck('id'))->pluck('id')->toArray())->count() }}</span><br />
                                    <span class="font-bold text-lg">Total de actas pendientes:</span>
                                    {{ array_sum(Auth::user()->electoralPrecincts->pluck('table')->toArray()) - App\Models\ElectoralRecord::whereIn('table_id', App\Models\Table::whereIn('electoral_precinct_id', Auth::user()->electoralPrecincts->pluck('id'))->pluck('id')->toArray())->count() }}<br /><br />
                                @break

                                {{-- @case('checker')
                                    Total de actas verificadas: 0 <br />
                                    Total de actas sin verificar: 0 <br />
                                @break --}}
                            @endswitch
                        </div>
                        {{-- <div class="grid grid-cols-[20%_80%]">
                            <div class="">
                                Cercado
                            </div>
                            <div class="">
                                <div class="mb-1 text-lg font-medium dark:text-white">Rosemary Ruiz (500 votos)</div>
                                <div class="w-full h-6 bg-gray-200 dark:bg-gray-700">
                                    <div class="h-6 bg-blue-600 dark:bg-blue-500 text-white text-center"
                                        style="width: 60%">
                                        45%</div>
                                </div>
                                <div class="mb-1 text-lg font-medium dark:text-white">Rosemary Ruiz (500 votos)</div>
                                <div class="w-full h-6 bg-gray-200 dark:bg-gray-700">
                                    <div class="h-6 bg-green-600 dark:bg-blue-500 text-white text-center"
                                        style="width: 12%">
                                        45%</div>
                                </div>
                                <div class="mb-1 text-lg font-medium dark:text-white">Rosemary Ruiz (500 votos)</div>
                                <div class="w-full h-6 bg-gray-200 dark:bg-gray-700">
                                    <div class="h-6 bg-yellow-600 dark:bg-blue-500 text-white text-center"
                                        style="width: 6%">
                                        45%</div>
                                </div>
                                <div class="mb-1 text-lg font-medium dark:text-white">Rosemary Ruiz (500 votos)</div>
                                <div class="w-full h-6 bg-gray-200 dark:bg-gray-700">
                                    <div class="h-6 bg-orange-600 dark:bg-blue-500 text-white text-center"
                                        style="width: 11%">
                                        45%</div>
                                </div>
                                <div class="mb-1 text-lg font-medium dark:text-white">Rosemary Ruiz (500 votos)</div>
                                <div class="w-full h-6 bg-gray-200 dark:bg-gray-700">
                                    <div class="h-6 bg-purple-600 dark:bg-blue-500 text-white text-center"
                                        style="width: 45%">
                                        45%</div>
                                </div>
                            </div>
                        </div>
                    </div> --}}
                    </div>
                </div>
            </div>
        </div>
</x-app-layout>
