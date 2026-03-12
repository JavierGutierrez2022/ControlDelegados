<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Pagina para el llenado de actas electorales') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
                <div class="p-6 lg:p-8 bg-white border-b border-gray-200">
                    <h1 class="text-2xl font-bold uppercase">Lista de actas electorales</h1>
                    @livewire('electoral-record-operator.electoral-record-operator-refresh')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
