<div class="p-5">
    <div class="text-3xl uppercase font-bold text-center py-5 text-orange-600">
        <kbd>(3) </kbd><span class="underline">Seleccionar Recinto</span>
    </div>

    <livewire:electoral-precinct.electoral-precinct-table provinceId="{{ $provinceId }}"
        municipalityId="{{ $municipalityId }}" />
    <br />
    <div class="grid grid-cols-2 gap-4">
        <div>
            <x-button wire:click="$dispatch('closeModal')" class="">ATR&Aacute;s</x-button>
        </div>
        <div class="text-right">
            &nbsp;
        </div>
    </div>
</div>
