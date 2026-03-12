<div class="py-8">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow sm:rounded-lg p-6">
            <h1 class="text-2xl font-bold mb-4">Importar resultados (1ra y 2da vuelta)</h1>

            @if (session('ok'))
                <div class="mb-4 p-3 rounded bg-green-100 text-green-800">{{ session('ok') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 p-3 rounded bg-red-100 text-red-800">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-6 gap-3 mb-4 items-end">
                <div class="md:col-span-1">
                    <x-label value="Departamento"/>
                    <div class="w-full border rounded px-3 py-2 bg-gray-50 text-gray-700">
                        {{ optional($departments->firstWhere('id',$departmentId))->name ?? 'Todos' }}
                    </div>
                </div>
                <div class="md:col-span-1">
                    <x-label value="Provincia"/>
                    <select class="w-full border rounded p-2" wire:model="provinceId" wire:loading.attr="disabled">
                        <option value="">-- Todas --</option>
                        @foreach($provinces as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-1">
                    <x-label value="Municipio"/>
                    <select class="w-full border rounded p-2" wire:model="municipalityId"
                        {{ !$provinceId ? 'disabled' : '' }} wire:loading.attr="disabled">
                        <option value="">-- Todos --</option>
                        @foreach($municipalities as $m)
                            <option value="{{ $m->id }}">{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-1">
                    <x-label value="Recinto"/>
                    <select class="w-full border rounded p-2" wire:model="precinctId"
                        {{ !$municipalityId && !$provinceId ? 'disabled' : '' }} wire:loading.attr="disabled">
                        <option value="">-- Todos --</option>
                        @foreach($precincts as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-1">
                    <x-label value=" " />
                    <x-button type="button" wire:click="applyFilters" class="w-full">Buscar</x-button>
                </div>
                <div class="text-sm text-gray-500 md:col-span-1">
                    <p>Aplica filtros antes de importar.</p>
                </div>
            </div>

            <form wire:submit.prevent="import" class="space-y-4">
                <div>
                    <x-label value="Archivo Excel (xlsx/xls/csv)" />
                    <input type="file" wire:model="file" accept=".xlsx,.xls,.csv" class="mt-1 block w-full border rounded p-2" />
                    @error('file')<div class="text-sm text-red-600 mt-1">{{ $message }}</div>@enderror
                </div>

                <div>
                    <x-label value="Indice de hoja" />
                    <input type="number" wire:model="sheet" class="mt-1 w-24 border rounded p-1" min="0" />
                    <p class="text-xs text-gray-500 mt-1">Usa 0 para la primera hoja, o 1..N (se ajusta automaticamente).</p>
                </div>

                <div>
                    <x-button type="submit" wire:loading.attr="disabled">
                        <span wire:loading.remove>Procesar</span>
                        <span wire:loading>Procesando...</span>
                    </x-button>
                </div>
            </form>

            <hr class="my-6">

            <div class="text-sm text-gray-700 space-y-2">
                <p><strong>Formato esperado:</strong> table_id o code, columnas <em>first_round_candidate1_votes ... first_round_candidate10_votes</em>, <em>first_round_valid/blank/null_votes</em> y columnas de segunda vuelta (<em>candidate1_votes, candidate2_votes, valid_votes, blank_votes, null_votes</em>).</p>
                <p>Solo se actualizaran las columnas presentes en el archivo.</p>
            </div>
        </div>
    </div>

    @if($showPreviewModal)
        <div class="fixed inset-0 flex items-center justify-center z-50 bg-black bg-opacity-50">
            <div class="bg-white rounded shadow-lg w-full max-w-6xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">Previsualizacion de resultados</h3>
                    <button class="text-gray-500" wire:click="$set('showPreviewModal', false)">&times;</button>
                </div>
                <div class="overflow-x-auto" style="max-height: 70vh;">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Departamento</th>
                                <th class="px-3 py-2 text-left">Provincia</th>
                                <th class="px-3 py-2 text-left">Municipio</th>
                                <th class="px-3 py-2 text-left">Recinto</th>
                                <th class="px-3 py-2 text-left">Mesa</th>
                                <th class="px-3 py-2 text-left">Codigo</th>
                                <th class="px-3 py-2 text-left">Campos actualizados</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($previewRows as $row)
                                <tr class="border-t">
                                    <td class="px-3 py-2">{{ $row['department'] ?? '-' }}</td>
                                    <td class="px-3 py-2">{{ $row['province'] ?? '-' }}</td>
                                    <td class="px-3 py-2">{{ $row['municipality'] ?? '-' }}</td>
                                    <td class="px-3 py-2">{{ $row['precinct'] ?? '-' }}</td>
                                    <td class="px-3 py-2">{{ $row['table_number'] ?? '-' }}</td>
                                    <td class="px-3 py-2">{{ $row['code'] ?? '-' }}</td>
                                    <td class="px-3 py-2">
                                        @if(!empty($row['columns']))
                                            <div class="space-y-1">
                                                @foreach($row['columns'] as $col => $val)
                                                    <div><span class="font-semibold">{{ $col }}:</span> {{ $val }}</div>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-gray-500">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-3 py-4 text-center text-gray-500">Sin datos.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex justify-end mt-4 gap-2">
                    <x-button wire:click="$set('showPreviewModal', false)">Guardar datos</x-button>
                </div>
            </div>
        </div>
    @endif
</div>


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.addEventListener('livewire:init', () => {
        Livewire.on('import-success', (e) => {
            if (window.Swal) {
                Swal.fire({ icon:'success', title: e.message ?? 'Importacion exitosa', timer:1500, showConfirmButton:false });
            }
        });
        Livewire.on('import-error', (e) => {
            if (window.Swal) {
                Swal.fire({ icon:'error', title: 'Error al procesar', text: e.message ?? 'Verifica el archivo o los filtros.' });
            }
        });
    });
</script>
