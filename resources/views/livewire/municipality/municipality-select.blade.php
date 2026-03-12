<div class="p-5">
    <div class="text-3xl uppercase font-bold text-center py-5 text-orange-600">
        <kbd>(2) </kbd><span class="underline">Seleccionar Municipio</span>
    </div>

    <livewire:municipality.municipality-table provinceId="{{ $provinceId }}" />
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
