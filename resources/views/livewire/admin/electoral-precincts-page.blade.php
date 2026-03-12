{{-- resources/views/livewire/admin/electoral-precincts-page.blade.php --}}

<div class="space-y-6">

    {{-- ========== Bootstrap solo para este Blade (quítalo si ya lo cargas en el layout) ========== --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    {{-- Filtros en cascada (1 sola fila) --}}
    <div class="grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
        {{-- Departamento (solo display) --}}
        <div>
            <x-label value="Departamento"/>
            <div class="w-full border rounded px-3 py-2 bg-gray-50 text-gray-700">
                {{ $departmentName ?? 'Tarija' }}
            </div>
        </div>

        {{-- Provincia --}}
        <div>
            <x-label value="Provincia"/>
            <select class="w-full border rounded p-2"
                    wire:model="provinceId"
                    wire:key="prov-{{ $provinceId ?? 'x' }}"
                    wire:loading.attr="disabled">
                <option value="">-- Todas --</option>
                @foreach($provinces as $p)
                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Municipio --}}
        <div>
            <x-label value="Municipio"/>
            <select class="w-full border rounded p-2"
                    wire:model="municipalityId"
                    wire:key="mun-{{ $provinceId }}-{{ $municipalityId ?? 'x' }}"
                    {{ !$provinceId ? 'disabled' : '' }}
                    wire:loading.attr="disabled">
                <option value="">-- Todos --</option>
                @foreach($municipalities as $m)
                    <option value="{{ $m->id }}">{{ $m->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Recinto --}}
        <div>
            <x-label value="Recinto"/>
            <select class="w-full border rounded p-2"
                    wire:model="precinctId"
                    wire:key="prec-{{ $municipalityId }}-{{ $precinctId ?? 'x' }}"
                    {{ !$municipalityId ? 'disabled' : '' }}
                    wire:loading.attr="disabled">
                <option value="">-- Todos --</option>
                @foreach($precinctOptions as $e)
                    <option value="{{ $e->id }}">{{ $e->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Por página --}}
        <div>
            <x-label value="Por página"/>
            <select class="w-full border rounded p-2" wire:model="perPage">
                @foreach([10,20,50,100] as $n)
                    <option value="{{ $n }}">{{ $n }}</option>
                @endforeach
            </select>
        </div>

        {{-- Botón Buscar (si aún quieres búsqueda manual) --}}
        <div class="text-right">
            <x-button type="button" wire:click="applyFilters" class="w-full md:w-auto">
                Buscar
            </x-button>
            
        </div>
    </div>

    <div class="flex items-center justify-between">
        <div class="text-sm text-gray-600 space-x-2">
            @if($provinceId)
                <span class="px-2 py-1 rounded bg-gray-100">
                    Provincia: <strong>{{ optional($provinces->firstWhere('id',$provinceId))->name }}</strong>
                </span>
            @endif
            @if($municipalityId)
                <span class="px-2 py-1 rounded bg-gray-100">
                    Municipio: <strong>{{ optional($municipalities->firstWhere('id',$municipalityId))->name }}</strong>
                </span>
            @endif
            @if($precinctId)
                <span class="px-2 py-1 rounded bg-gray-100">
                    Recinto: <strong>{{ optional($precinctOptions->firstWhere('id',$precinctId))->name }}</strong>
                </span>
            @endif
           

            @if(session()->has('ok'))
                <span class="px-3 py-1 rounded bg-green-100 text-green-800">{{ session('ok') }}</span>
            @endif
            @if(session()->has('error'))
                <span class="px-3 py-1 rounded bg-red-100 text-red-800">{{ session('error') }}</span>
            @endif
        </div>

        <div class="flex flex-col gap-4 mt-3">
            <div class="flex-1 border rounded p-3 bg-gray-50">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                    <div>
                        <x-label value="Archivo Excel (recinto, mesa, codigo)"/>
                        <input type="file" wire:model="bulkFile" accept=".xlsx,.xls,.csv"
                            class="w-full text-sm border rounded px-2 py-1 bg-white">
                        @error('bulkFile')
                            <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <x-label value="Indice de hoja (0 = primera)"/>
                        <x-input type="number" min="0" wire:model="bulkSheet" placeholder="0"/>
                        @error('bulkSheet')
                            <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex flex-wrap gap-2 md:col-span-1">
                        <div class="w-full md:w-auto">
                            <x-button type="button" wire:click="parseBulkCodes" wire:loading.attr="disabled"
                                wire:target="bulkFile,parseBulkCodes" class="w-full">
                                Cargar y previsualizar
                            </x-button>
                        </div>
                        <div class="w-full md:w-auto">
                            <x-secondary-button type="button" wire:click="exportExcel" class="w-full"> Exportar Excel </x-secondary-button>
                        </div>
                        <div class="text-sm text-gray-500" wire:loading wire:target="bulkFile">
                            Subiendo archivo...
                        </div>
                    </div>
                </div>
                <p class="text-xs text-gray-500 mt-2">
                    Se procesan solo los recintos del filtro actual. Columnas requeridas: recinto, mesa, codigo.
                </p>
            </div>

            <div class="flex-1 border rounded p-3 bg-gray-50">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    <div class="md:col-span-2">
                        <x-label value="Archivo Excel (recinto, mesa, codigo, candidato1..10, votosvalidos, votosblancos, votosnulos)"/>
                        <input type="file" wire:model="votesFile" accept=".xlsx,.xls,.csv"
                            class="w-full text-sm border rounded px-2 py-1 bg-white">
                        @error('votesFile')
                            <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <x-label value="Indice de hoja (0 = primera)"/>
                        <x-input type="number" min="0" wire:model="votesSheet" placeholder="0"/>
                        @error('votesSheet')
                            <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-button type="button" wire:click="parseVotes" wire:loading.attr="disabled"
                            wire:target="votesFile,parseVotes">
                            Cargar votos y previsualizar
                        </x-button>
                    </div>
                </div>
                <p class="text-xs text-gray-500 mt-2">
                    Se procesan solo los recintos del filtro actual. Coincide por codigo de mesa o recinto+mesa.
                </p>
            </div>
        </div>
                
    </div>

    {{-- Tabla --}}
    <div class="overflow-x-auto bg-white shadow rounded" wire:loading.class="opacity-60">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-100">
            <tr>
                <th class="px-3 py-2 text-center">N°</th>
                <th class="px-3 py-2 text-left">Recinto</th>
                <th class="px-3 py-2 text-left">Municipio</th>
                <th class="px-3 py-2 text-left">Provincia</th>
                <th class="px-3 py-2 text-left">Departamento</th>
                <th class="px-3 py-2 text-center">Habilitados</th>
                <th class="px-3 py-2 text-center">Deshabilitados</th>
                <th class="px-3 py-2 text-center">Total</th>
                {{-- NUEVA COLUMNA: cantidad de mesas --}}
                <th class="px-3 py-2 text-center">Mesas (total)</th>
                {{-- Columna de acción para abrir modal de mesas --}}
                <th class="px-3 py-2 text-center">Mesas</th>
                <th class="px-3 py-2 text-center">Acciones</th>
            </tr>
            </thead>
            <tbody>
            @forelse($precincts as $p)
                <tr class="border-t">
                    <!-- Numeración -->
                    <td class="px-3 py-2 text-center">
                        {{ $loop->iteration + ($precincts->firstItem() - 1) }}
                    </td>

                    <td class="px-3 py-2">
                        <div class="font-semibold">{{ $p->name }}</div>
                        <div class="text-gray-500 text-xs">{{ $p->address }}</div>
                    </td>

                    <td class="px-3 py-2">{{ $p->municipality->name ?? '-' }}</td>
                    <td class="px-3 py-2">{{ $p->municipality->province->name ?? '-' }}</td>
                    <td class="px-3 py-2">{{ $p->municipality->province->department->name ?? '-' }}</td>

                    <td class="px-3 py-2 text-center font-semibold">
                        {{ number_format((int) $p->enabled) }}
                    </td>
                    <td class="px-3 py-2 text-center font-semibold">
                        {{ number_format((int) $p->disabled) }}
                    </td>
                    <td class="px-3 py-2 text-center font-semibold">
                        {{ number_format((int) ($p->enabled ?? 0) + (int) ($p->disabled ?? 0)) }}
                    </td>

                    {{-- NUEVA CELDA: cantidad de mesas --}}
                    <td class="px-3 py-2 text-center font-semibold">
                        {{ number_format(
                            (int) ($p->table
                                ?? ($p->tables_count ?? (is_iterable($p->tables ?? null) ? count($p->tables) : 0)))
                        ) }}
                    </td>

                    {{-- Botón para ver/editar mesas --}}
                    <td class="px-3 py-2 text-center">
                        <x-button type="button" size="xs" wire:click="openTables({{ $p->id }})">
                            Ver / Editar
                        </x-button>
                    </td>

                    <td class="px-3 py-2 text-center space-x-2">
                        <x-button type="button" size="xs" wire:click="openEdit({{ $p->id }})">Editar</x-button>
                        <x-danger-button type="button" size="xs" wire:click="delete({{ $p->id }})">Eliminar</x-danger-button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="px-3 py-6 text-center text-gray-500">Sin resultados…</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $precincts->links() }}</div>

    {{-- ===================== MODAL Bootstrap: Form Recinto ===================== --}}
    <div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ $editingId ? 'Editar recinto' : 'Nuevo recinto' }}</h5>
                    <button type="button" class="btn-close" aria-label="Close"
                            wire:click="$set('showForm', false)"></button>
                </div>

                <div class="modal-body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-label value="Municipio"/>
                            <select class="w-full border rounded p-2" wire:model="form.municipality_id">
                                <option value="">-- Seleccione --</option>
                                @foreach($municipalities as $m)
                                    <option value="{{ $m->id }}">{{ $m->name }}</option>
                                @endforeach
                            </select>
                            @error('form.municipality_id') <div class="text-xs text-danger mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div>
                            <x-label value="Nombre"/>
                            <x-input class="w-full" type="text" wire:model="form.name"/>
                            @error('form.name') <div class="text-xs text-danger mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div>
                            <x-label value="Dirección"/>
                            <x-input class="w-full" type="text" wire:model="form.address"/>
                        </div>

                        <div>
                            <x-label value="Sede electoral (opcional)"/>
                            <x-input class="w-full" type="text" wire:model="form.electoral_seat"/>
                        </div>

                        {{-- Cantidades numéricas --}}
                        <div>
                            <x-label value="Habilitados"/>
                            <x-input class="w-full" type="number" min="0" wire:model="form.enabled"/>
                            @error('form.enabled') <div class="text-xs text-danger mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <x-label value="Deshabilitados"/>
                            <x-input class="w-full" type="number" min="0" wire:model="form.disabled"/>
                            @error('form.disabled') <div class="text-xs text-danger mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div>
                            <x-label value="Estado registro"/>
                            <select class="w-full border rounded p-2" wire:model="form.state">
                                <option value="ACTIVO">Activo</option>
                                <option value="INACTIVO">Inactivo</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <x-secondary-button type="button" data-bs-dismiss="modal"
                        wire:click="$set('showForm', false)">Cancelar</x-secondary-button>
                    <x-button type="button" wire:click="save">Guardar</x-button>
                </div>
            </div>
        </div>
    </div>

    {{-- ===================== MODAL Bootstrap: Mesas del recinto ===================== --}}
    <div class="modal fade" id="tablesModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Mesas del recinto</h5>
                    <button type="button" class="btn-close" aria-label="Close"
                            wire:click="$set('showTables', false)"></button>
                </div>

                <div class="modal-body">
                    <div class="d-flex align-items-end gap-3 mb-3">
                        <div class="flex-1 w-100">
                            <x-label value="Número de mesa"/>
                            <x-input class="w-full" type="text" wire:model="newTableNumber" placeholder="Ej. 001"/>
                        </div>
                        <x-button type="button" wire:click="addTable">Agregar mesa</x-button>
                        <x-secondary-button type="button" wire:click="saveTableCodes">Guardar codigos</x-secondary-button>
                    </div>

                    <div class="border rounded p-3 bg-gray-50 mb-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                            <div>
                                <x-label value="Archivo Excel (mesa + codigo)" />
                                <input type="file" wire:model="codesFile" accept=".xlsx,.xls,.csv"
                                       class="w-full text-sm border rounded px-2 py-1 bg-white">
                                @error('codesFile')
                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <x-label value="Indice de hoja (0 = primera)" />
                                <x-input type="number" min="0" wire:model="codesSheet" placeholder="0" />
                                @error('codesSheet')
                                    <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex gap-2 items-center">
                                <x-button type="button" wire:click="importCodesFromExcel" wire:loading.attr="disabled"
                                    wire:target="codesFile,importCodesFromExcel">
                                    Cargar Excel
                                </x-button>
                                <div class="text-sm text-gray-500" wire:loading wire:target="codesFile">
                                    Subiendo archivo...
                                </div>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">
                            El archivo debe tener columnas "mesa" y "codigo". Solo se actualizaran las mesas que existan en el recinto.
                        </p>
                    </div>

                                        <div class="overflow-x-auto border rounded">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Mesa</th>
                                <th class="px-3 py-2 text-left">Codigo</th>
                                <th class="px-3 py-2 text-left">Estado</th>
                                <th class="px-3 py-2 text-center">Acciones</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($tables as $t)
                                <tr class="border-t">
                                    <td class="px-3 py-2 font-semibold">{{ $t->table_number }}</td>
                                    <td class="px-3 py-2">
                                        <x-input class="w-full" type="text"
                                            wire:model.defer="tableCodes.{{ $t->id }}"
                                            placeholder="Sin codigo" />
                                    </td>
                                    <td class="px-3 py-2">{{ $t->state }}</td>
                                    <td class="px-3 py-2 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <x-danger-button type="button" size="xs" wire:click="deleteTable({{ $t->id }})">
                                                Eliminar
                                            </x-danger-button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Sin mesas.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                <div class="modal-footer"><div class="modal-footer">
                    <x-secondary-button type="button" data-bs-dismiss="modal"
                        wire:click="$set('showTables', false)">Cerrar</x-secondary-button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.getElementById('tablesModal');
            if (!el) return;

            const tablesModal = bootstrap.Modal.getOrCreateInstance(el, {
                backdrop: 'static',
                keyboard: false
            });

            window.addEventListener('lw:open-tables', () => tablesModal.show());
            window.addEventListener('lw:close-tables', () => tablesModal.hide());

            el.addEventListener('hidden.bs.modal', () => {
                Livewire.dispatch('tables-modal-closed');
            });
        });
    </script>

    {{-- ========= Sincronizar booleanos Livewire <-> Bootstrap modals ========= --}}
    <script>
        document.addEventListener('livewire:init', () => {
            const formEl   = document.getElementById('formModal');
            const tablesEl = document.getElementById('tablesModal');

            const formModal   = new bootstrap.Modal(formEl,   { backdrop: 'static', keyboard: false });
            const tablesModal = new bootstrap.Modal(tablesEl, { backdrop: 'static', keyboard: false });

            Livewire.hook('morph.updated', ({ component }) => {
                try {
                    const showForm   = component.$wire.get('showForm');
                    const showTables = component.$wire.get('showTables');

                    if (showForm)   formModal.show();   else formModal.hide();
                    if (showTables) tablesModal.show(); else tablesModal.hide();
                } catch (e) {}
            });

            formEl.addEventListener('hidden.bs.modal', () => {
                Livewire.find(@this.__instance.id).set('showForm', false);
            });
            tablesEl.addEventListener('hidden.bs.modal', () => {
                Livewire.find(@this.__instance.id).set('showTables', false);
            });

            Livewire.on('table-code-saved', () => {
                const showAlert = () => {
                    if (window.Swal) {
                        return Swal.fire({
                            icon: 'success',
                            title: 'Codigo guardado',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                    return Promise.resolve();
                };

                showAlert().then(() => {
                    tablesModal.hide();
                    Livewire.find(@this.__instance.id).set('showTables', false);
                });
            });
        });
    </script>

</div>









    {{-- Modal carga masiva de codigos --}}
    @if($showBulkModal)
        <div class="fixed inset-0 flex items-center justify-center z-50 bg-black bg-opacity-50">
            <div class="bg-white rounded shadow-lg w-full max-w-5xl p-6">
                <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold">Previsualizacion de codigos (Excel)</h3>
                <button class="text-gray-500" wire:click="$set('showBulkModal', false)">&times;</button>
            </div>
            <div class="overflow-x-auto mb-4" style="max-height: 60vh;">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-3 py-2 text-left">Recinto</th>
                            <th class="px-3 py-2 text-left">Mesa</th>
                            <th class="px-3 py-2 text-left">Codigo actual</th>
                            <th class="px-3 py-2 text-left">Codigo nuevo</th>
                            <th class="px-3 py-2 text-left">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bulkRows as $row)
                            <tr class="border-t">
                                <td class="px-3 py-2">{{ $row['precinct_name'] }}</td>
                                <td class="px-3 py-2">{{ $row['table_number'] }}</td>
                                <td class="px-3 py-2">{{ $row['current_code'] }}</td>
                                <td class="px-3 py-2 font-semibold">{{ $row['new_code'] }}</td>
                                <td class="px-3 py-2">
                                    @if($row['found'])
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs">Encontrado</span>
                                    @else
                                        <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs">No encontrado</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Sin datos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex justify-end gap-2">
                <x-secondary-button wire:click="$set('showBulkModal', false)">Cerrar</x-secondary-button>
                <x-button wire:click="applyBulkCodes" wire:loading.attr="disabled">Aplicar cambios</x-button>
            </div>
        </div>
        </div>
    @endif

    {{-- Modal previsualizacion de votos --}}
    @if($showVotesModal)
        <div class="fixed inset-0 flex items-center justify-center z-50 bg-black bg-opacity-50">
            <div class="bg-white rounded shadow-lg w-full max-w-6xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">Previsualizacion de votos</h3>
                    <button class="text-gray-500" wire:click="$set('showVotesModal', false)">&times;</button>
                </div>
                <div class="overflow-x-auto" style="max-height: 70vh;">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Recinto</th>
                                <th class="px-3 py-2 text-left">Mesa</th>
                                <th class="px-3 py-2 text-left">Codigo</th>
                                <th class="px-3 py-2 text-left">Estado</th>
                                <th class="px-3 py-2 text-left">Votos (campos)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($votesPreview as $row)
                                <tr class="border-t">
                                    <td class="px-3 py-2">{{ $row['precinct'] ?? '-' }}</td>
                                    <td class="px-3 py-2">{{ $row['table_number'] ?? '-' }}</td>
                                    <td class="px-3 py-2">{{ $row['code'] ?? '-' }}</td>
                                    <td class="px-3 py-2">
                                        @if($row['found'])
                                            <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs">Encontrado</span>
                                        @else
                                            <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs">No encontrado</span>
                                        @endif
                                    </td>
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
                                <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Sin datos.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex justify-end mt-4 gap-2">
                    <x-button type="button" wire:click="applyVotes" wire:loading.attr="disabled">Guardar datos</x-button>
                </div>
            </div>
        </div>
    @endif
