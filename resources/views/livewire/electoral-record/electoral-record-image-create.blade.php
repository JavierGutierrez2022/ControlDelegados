<div class="p-5">
    <div class="text-3xl uppercase font-bold text-center py-5 text-orange-600">
        <kbd>(5) </kbd><span class="underline">Completar informacion</span>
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

    @if ($image != null)
        <img src="{{ $image->temporaryUrl() }}" class="w-full rounded">
    @endif
    @error('image')
        <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
            <span class="error">{{ $message }}</span>
        </div>
    @enderror
    {{-- <div class="grid grid-cols-2 h-64 gap-4">
            <div>
                <canvas id="canvas" width="600" height="400"></canvas>

            </div>
        @else
            <div class="bg-blue-600">Seleccione la imagen del acta electoral correspondiente</div>
        @endif
        <div class="bg-red-600">&nbsp;</div> --}}
    {{-- </div> --}}

    {{-- <div class="grid grid-cols-3 gap-4 mt-4">
        <div class="text-center">
            <div>
                <x-label for="name" value="{{ __('CODIGO DE MESA') }}" />
                <x-input type="number" wire:model='code' />
            </div>

            @error('code')
                <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
                    <span class="error">{{ $message }}</span>
                </div>
            @enderror

            <div class="mt-4">
                <x-label for="qualified_electors" value="{{ __('ELECTORES HABILITADOS') }}" />
                <x-input type="number" wire:model='qualified_electors' />
            </div>

            @error('qualified_electors')
                <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
                    <span class="error">{{ $message }}</span>
                </div>
            @enderror
        </div>
        <div class="text-center">
            <div>
                <x-label for="coballots_in_national_amphorade" value="{{ __('PAPELETAS EN A. N.') }}" />
                <x-input type="number" wire:model='coballots_in_national_amphorade' />
            </div>

            @error('coballots_in_national_amphorade')
                <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
                    <span class="error">{{ $message }}</span>
                </div>
            @enderror

            <div class="mt-4">
                <x-label for="ballots_in_departmental_amphora" value="{{ __('PAPELETAS EN A. D.') }}" />
                <x-input type="number" wire:model='ballots_in_departmental_amphora' />
            </div>

            @error('ballots_in_departmental_amphora')
                <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
                    <span class="error">{{ $message }}</span>
                </div>
            @enderror
        </div>
        <div class="text-center">
            <div>
                <x-label for="national_unused_ballots" value="{{ __('SIN USAR EN A. N.') }}" />
                <x-input type="number" wire:model='national_unused_ballots' />
            </div>

            @error('national_unused_ballots')
                <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
                    <span class="error">{{ $message }}</span>
                </div>
            @enderror

            <div class="mt-4">
                <x-label for="departmental_unused_ballots" value="{{ __('SIN USAR EN A. D.') }}" />
                <x-input type="number" wire:model='departmental_unused_ballots' />
            </div>

            @error('departmental_unused_ballots')
                <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
                    <span class="error">{{ $message }}</span>
                </div>
            @enderror
        </div>
    </div> --}}

    {{-- @if ($image)
    @endif

    @foreach (App\Models\Position::where('id', 1)->get() as $position)
        <div class="my-4  text-4xl uppercase text-center bg-sky-700 text-white">
            {{ $position->name }}
        </div>
        <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
            @foreach (App\Models\Candidate::where('position_id', $position->id)->get() as $candidate)
                <div class="w-48">
                    <img src="{{ $candidate->photo }}" alt="candidate" class="w-full" style="height: 200px;">
                    <div class="xl text-center w-full font-bold h-11">{{ $candidate->name }}</div>
                    <x-input type="text" class="w-full" />
                </div>
            @endforeach
        </div>
    @endforeach
    <br /> --}}
    <div class="grid grid-cols-2 gap-4 mt-4">
        <div>
            <x-button wire:click="$dispatch('closeModal')" class="">ATR&Aacute;s</x-button>
        </div>
        <div class="text-right">
            <x-button wire:click="save" class="">REGISTRAR ACTA ELECTORAL</x-button>
        </div>
    </div>
</div>
