<div class="p-5">
    <div class="text-3xl uppercase font-bold text-center py-5 text-orange-600">
        <span class="underline">Cambiar imagen de acta electoral</span>
    </div>
    <table class="text-xl">
        <thead>
            <tr>
                <th class="border border-black pl-4">PROVINCIA</th>
                <th class="border border-black pl-4">MUNICIPIO</th>
                <th class="border border-black pl-4">RECINTO</th>
                <th class="border border-black pl-4">MESA</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="border border-black text-center">{{ $province->name }}</td>
                <td class="border border-black text-center">{{ $municipality->name }}</td>
                <td class="border border-black text-center">{{ $electoralPrecinct->name }}</td>
                <td class="border border-black text-center">{{ $table->table_number }}</td>
            </tr>
        </tbody>
    </table>
    <br>

    <input type="file" wire:model="image" accept="image/*" class="mb-3">
    @error('image')
        <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
            <span class="error">{{ $message }}</span>
        </div>
    @enderror

    @if ($image != null)
        <img src="{{ $image->temporaryUrl() }}" class="w-full rounded">
    @else
        <img src="{{ asset('storage/uploads/' . $electoralRecord->slug . '.png') }}" class="w-full rounded">
    @endif

    <div class="grid grid-cols-2 gap-4 mt-4">
        <div>
            <x-button wire:click="save" class="">ACTUALIZAR IMAGEN DEL ACTA</x-button>
        </div>
        <div class="text-right">
            <x-button wire:click="$dispatch('closeModal')" class="">SALIR</x-button>
        </div>
    </div>
</div>
