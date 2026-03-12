<div class="p-5">
    <div class="text-3xl uppercase font-bold text-center py-5 text-orange-600">
        <span class="underline">Seleccione todos los recintos que desea asignar al usuario</span>
    </div>
    <livewire:electoral-precinct-user.electoral-precinct-user-add-table userId="{{ $userId }}" />

    <div class="grid grid-cols-2 gap-4 mt-4">
        <div>
            <x-button wire:click="$dispatch('closeModal')" class="">Atr&Aacute;s</x-button>
        </div>
        <div class="text-right">

        </div>
    </div>
</div>
