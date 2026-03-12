<div class="p-5">
    <div class="text-3xl uppercase font-bold text-center py-5 text-orange-600">
        <span class="underline">Recintos del usuario: {{ $user->name }}</span>
    </div>
    {{-- TODO: FALTA PASAR EL PARAMETRO DEL USER ID AL COMPONENTE --}}
    <x-button
        class="inline-flex items-center px-4 py-2 bg-green-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 focus:bg-green-700 active:bg-green-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-50 transition ease-in-out duration-150"
        onclick="Livewire.dispatch('openModal', {component: 'electoral-precinct-user.electoral-precinct-user-add',  arguments: { userId: {{ $userId }} }})">
        Asignar más recintos al usuario
    </x-button>
    <livewire:electoral-precinct-user.electoral-precinct-user-table userId="{{ $userId }}" />
    <div class="grid grid-cols-2 gap-4 mt-4">
        <div>
            <x-button wire:click="$dispatch('closeModal')" class="">SALIR</x-button>
        </div>
        <div class="text-right">

        </div>
    </div>
</div>
