<div class="p-5">
    <div class="text-3xl uppercase font-bold text-center py-5 text-orange-600">
        <span class="underline">Completar la informacion del acta</span>
    </div>

    {{-- CABECERA --}}
    <table class="text-xl w-full">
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

    <div class="grid grid-cols-2 gap-4">
        {{-- IMAGEN DEL ACTA --}}
        <div>
            <img src="{{ $electoralRecord->image_url }}" class="w-full rounded" alt="Acta">
        </div>

        {{-- DATOS DEL ACTA (SOLO LECTURA) --}}
        <div>
            <fieldset class="border border-gray-300 rounded p-4">
                <legend class="text-lg font-bold text-gray-700">DATOS DEL ACTA</legend>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <div class="mt-4">
                            <x-label for="code" value="{{ __('CODIGO DE MESA') }}" />
                            <x-input disabled type="text" wire:model="code" class="w-full" />
                        </div>

                        @error('code')
                            <div class="p-1 mb-1 text-xs text-red-800">{{ $message }}</div>
                        @enderror

                        <div class="mt-4">
                            <x-label for="qualified_electors" value="{{ __('ELECTORES HABILITADOS EN MESA') }}" />
                            <x-input disabled type="number" min="0" wire:model="qualified_electors" class="w-full" />
                        </div>

                        @error('qualified_electors')
                            <div class="p-1 mb-1 text-xs text-red-800">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <div class="mt-4">
                            <x-label for="ballots_in_departmental_amphora" value="{{ __('PAPELETAS EN ANFORA DEPARTAMENTAL') }}" />
                            <x-input disabled type="number" min="0" wire:model="ballots_in_departmental_amphora" class="w-full" />
                        </div>

                        @error('ballots_in_departmental_amphora')
                            <div class="p-1 mb-1 text-xs text-red-800">{{ $message }}</div>
                        @enderror

                        <div class="mt-4">
                            <x-label for="departmental_unused_ballots" value="{{ __('PAPELETAS SIN USAR EN ANFORA DPTAL.') }}" />
                            <x-input disabled type="number" min="0" wire:model="departmental_unused_ballots" class="w-full" />
                        </div>

                        @error('departmental_unused_ballots')
                            <div class="p-1 mb-1 text-xs text-red-800">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </fieldset>

            {{-- BLOQUES DE VOTOS (SOLO LECTURA) --}}
            <div class="grid grid-cols-2 gap-4 mt-4">
                <fieldset class="border-2 border-orange-400 rounded p-4">
                    <legend class="text-lg font-bold text-gray-700">VOTOS CANDIDATOS</legend>

                    <div class="mt-2">
                        <x-label value="{{ __('PDC') }}" />
                        <x-input disabled type="number" min="0" class="w-full" wire:model="candidate1_votes" />
                    </div>

                    <div class="mt-2">
                        <x-label value="{{ __('LIBRE') }}" />
                        <x-input disabled type="number" min="0" class="w-full" wire:model="candidate2_votes" />
                    </div>

                    <div class="mt-4">
                        <x-label value="{{ __('VOTOS VALIDOS (PDC + LIBRE)') }}" />
                        @php
                            $validVotes = (int)($candidate1_votes ?? 0) + (int)($candidate2_votes ?? 0);
                        @endphp
                        {{-- <div class="w-full px-3 py-2 bg-gray-100 rounded font-bold">
                            {{ $validVotes }}
                        </div> --}}
                        <div class="w-full px-3 py-2 bg-gray-100 rounded font-bold">
                            {{ $this->validVotes }}
                        </div>
                    </div>
                </fieldset>

                <fieldset class="border-2 border-gray-400 rounded p-4">
                    <legend class="text-lg font-bold text-gray-700">BLANCOS / NULOS</legend>

                    <div class="mt-2">
                        <x-label value="{{ __('VOTOS EN BLANCO') }}" />
                        <x-input disabled type="number" min="0" class="w-full" :value="$blank_votes" />
                    </div>

                    <div class="mt-2">
                        <x-label value="{{ __('VOTOS NULOS') }}" />
                        <x-input disabled type="number" min="0" class="w-full" :value="$null_votes" />
                    </div>

                    {{-- CONTROL DE CONSISTENCIA --}}
                    <div class="mt-4">
                        <x-label value="{{ __('CONTROL: Válidos + Blancos + Nulos') }}" />
                        @php
                            $sum = (int)$validVotes + (int)($blank_votes ?? 0) + (int)($null_votes ?? 0);
                            $ok  = $ballots_in_departmental_amphora !== null
                                && (int)$sum === (int)$ballots_in_departmental_amphora;
                        @endphp
                        <div class="w-full px-3 py-2 rounded font-bold {{ $ok ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                            {{ $sum }} {{ $ok ? 'OK' : '≠ Papeletas en Ánfora Dptal.' }}
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>
    </div>

    {{-- TARJETAS VISUALES DE CANDIDATOS (SOLO LECTURA) --}}
    <div class="mt-6">
        <div class="grid grid-cols-2 gap-6">
            {{-- CANDIDATO 1 --}}
            <div class="rounded-2xl shadow border border-orange-300 overflow-hidden">
                <div class="bg-orange-600 text-white text-center font-extrabold uppercase tracking-wide py-3 px-2">
                    PDC
                </div>
                <div class="bg-gray-200 aspect-[3/4] flex items-center justify-center">
                    <img
                        src="{{ asset('images/rodrigo2.png') }}"
                        alt="Foto candidato 1"
                        class="h-full w-auto object-cover"
                    >
                </div>
                <div class="p-3">
                    <x-input type="number" min="0" class="w-full text-center text-lg" :value="$candidate1_votes" disabled />
                </div>
            </div>

            {{-- CANDIDATO 2 --}}
                        <div class="rounded-2xl shadow border border-orange-300 overflow-hidden">
                <div class="bg-orange-600 text-white text-center font-extrabold uppercase tracking-wide py-3 px-2">
                    LIBRE
                </div>
                <div class="bg-gray-200 aspect-[3/4] flex items-center justify-center">
                    <img
                        src="{{ asset('images/tuto2.png') }}"
                        alt="Foto candidato 2"
                        class="h-full w-auto object-cover"
                    >
                </div>
                <div class="p-3">
                    <x-input type="number" min="0" class="w-full text-center text-lg" :value="$candidate2_votes" disabled />
                </div>
            </div>
        </div>
    </div>

    {{-- ACCIONES --}}
    <div class="grid grid-cols-3 gap-4 mt-4">
        <div>
            <x-button wire:click="$dispatch('closeModal')">SALIR</x-button>
        </div>

        <div class="text-center">
            <input type="checkbox" id="observed" disabled {{ $observed ? 'checked' : '' }}>
            <label for="observed">Marcar si existen observaciones</label>
        </div>

        @if (!$electoralRecord->verified)
            <div class="text-right">
                <x-button wire:click="verifyElectoralRecord">VERIFICAR Y BLOQUEAR ACTA</x-button>
            </div>
        @else
            <div class="text-right">
                <x-button wire:click="removeElectoralRecordVerification">QUITAR VERIFICACION Y DESBLOQUEAR ACTA</x-button>
            </div>
        @endif
    </div>
</div>
