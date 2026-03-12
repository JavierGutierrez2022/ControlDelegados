<section class="flex bg-orange-300 flex-col gap-10 py-8">
    <div class="m-4">
        <label for="municipality" class="block font-medium text-gray-700 text-xl"> Seleccionar municipio</label>
        <select id="municipality" wire:model="municipality_id" wire:change="vote_total"
            class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
            <option value="">-- Seleccionar municipio --</option>
            @foreach ($municipalities as $municipality)
                <option value="{{ $municipality->id }}">{{ $municipality->name }}</option>
            @endforeach
        </select>
    </div>
    @if ($municipality_name != null)
        <section class=" w-full flex items-center justify-center flex-col gap-4">
            <div
                class="flex items-center justify-center bg-white py-4 px-16 text-4xl rounded-md bg-opacity-80 md:flex-row flex-col text-center">
                <span>CANDIDATOS AL</span>&nbsp;
                <span class=" font-black">TRIBUNAL SUPREMO DE JUSTICIA</span>
            </div>

            <div class="flex flex-row ">
                <div class="flex items-center justify-center bg-white py-4 px-16 text-4xl rounded-md">
                    <span class="font-black">{{ $municipality_name->name }}</span>
                </div>
            </div>
        </section>
        <div wire:poll.1s="vote_total">
            <section class="flex flex-col w-full gap-8">
                <div class="flex text-4xl mx-12 gap-8 md:flex-row flex-col">
                    <div
                        class="flex-1 flex items-center justify-center flex-col gap-2 bg-gray-500 text-white py-4 rounded-md text-center">
                        <span>Votos</span>
                        <span>Totales</span>
                        <span class="font-black bg-gray-900 px-4 py-2">
                            {{ $total_vote_ }}
                        </span>
                    </div>
                    <div
                        class="flex-1 flex items-center justify-center flex-col gap-2 bg-gray-500 text-white py-4 rounded-md text-center">
                        <span>Votos</span>
                        <span>Blancos</span>
                        <span class="font-black bg-gray-900 px-4 py-2">
                            {{ $blank_votes }}%
                        </span>
                    </div>
                    <div
                        class="flex-1 flex items-center justify-center flex-col gap-2 bg-gray-500 text-white py-4 rounded-md text-center">
                        <span>Votos</span>
                        <span>Nulos</span>
                        <span class="font-black bg-gray-900 px-4 py-2">
                            {{ $null_votes }}%
                        </span>
                    </div>
                    <div
                        class="flex-1 flex items-center justify-center flex-col gap-2 bg-gray-500 text-white py-4 rounded-md text-center">
                        <span>Mesas</span>
                        <span>Escrutadas</span>
                        <span class="font-black bg-gray-900 px-4 py-2">
                            {{ $tables_counted }}
                        </span>
                    </div>
                    <div
                        class="flex-1 flex items-center justify-center flex-col gap-2 bg-gray-500 text-white py-4 rounded-md text-center">
                        <span>Mesas</span>
                        <span>Restantes</span>
                        <span class="font-black bg-gray-900 px-4 py-2">
                            {{ $remaining_tables }}
                        </span>
                    </div>
                    <div
                        class="flex-1 flex items-center justify-center flex-col gap-2 bg-gray-500 text-white py-4 rounded-md text-center">
                        <span>Total de</span>
                        <span>Mesas</span>
                        <span class="font-black bg-gray-900 px-4 py-2">
                            {{ $total_tables }}
                        </span>
                    </div>
                    <br>
                    <br>
                </div>
                <section class="flex md:flex-row flex-col justify-center items-center gap-12 flex-wrap mx-4">
                    @foreach ($justicia_women as $item)
                        <section class="bg-white rounded-md flex p-4 bg-opacity-50 md:w-80 w-full">
                            <section
                                class="bg-slate-400 rounded-md p-4 flex flex-col justify-start items-center md:w-80 w-full h-96">
                                <img class=" w-48 border-2 rounded-tr-lg rounded-tl-lg border-black"
                                    src="../{{ $item->photo }}" />
                                <span class="text-3xl font-black bg-gray-900 text-center py-2 text-white w-48 ">Votos
                                    {{ $item->quantity }}</span>
                                <span class="text-2xl">{{ $item->percentage }}%</span>
                                <span class="text-lg text-black text-center mt-2">{{ $item->name }}</span>
                            </section>
                        </section>
                    @endforeach
                </section>
            </section>
        </div>
    @endif
</section>
