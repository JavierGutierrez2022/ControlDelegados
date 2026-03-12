<div class="p-5">
    <div class="text-3xl uppercase font-bold text-center py-5 text-orange-600">
        <kbd>(4) </kbd><span class="underline">Seleccionar Mesa</span>
    </div>

    <div class="mt-4 flex flex-wrap">

        @foreach ($tables as $table)
            @if (!in_array($table->id, $tableIds))
                <a wire:click="$dispatch('openModal', { component: 'electoral-record-image.electoral-record-image-create', arguments: { provinceId: {{ $provinceId }}, municipalityId: {{ $municipalityId }}, electoralPrecinctId: {{ $electoralPrecinctId }}, tableId: {{ $table->id }} } })"
                    class="rounded-xl flex cursor-pointer w-24 h-24 items-center bg-green-400 hover:bg-green-500 border border-solid border-green-900 m-2 justify-center">
                    {{ $table->table_number }}
                </a>
            @else
                @php
                    $er = App\Models\ElectoralRecord::where('table_id', $table->id)->first();
                @endphp
                <a wire:click="$dispatch('openModal', { component: 'electoral-record-image.electoral-record-image-update', arguments: { electoralRecordId: {{ $er->id }} } })"
                    class="rounded-xl flex cursor-pointer w-24 h-24 items-center bg-red-400 hover:bg-red-500 border border-solid border-red-900 m-2 justify-center">
                    {{ $table->table_number }}
                </a>
            @endif
        @endforeach

    </div>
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
