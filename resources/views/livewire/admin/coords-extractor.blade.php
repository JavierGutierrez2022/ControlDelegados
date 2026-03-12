<div class="py-8">
  <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
    <div class="bg-white shadow sm:rounded-lg p-6">
      <h1 class="text-2xl font-bold mb-4">Extractor de Coordenadas (Excel)</h1>

      @if (session('ok'))
        <div class="mb-4 p-3 rounded bg-green-100 text-green-800">{{ session('ok') }}</div>
      @endif
      @if (session('error'))
        <div class="mb-4 p-3 rounded bg-red-100 text-red-800">{{ session('error') }}</div>
      @endif

      <form wire:submit.prevent="parse" class="space-y-4">
        <div>
          <x-label value="Archivo Excel (xlsx/xls/csv)"/>
          <input type="file" wire:model="file" accept=".xlsx,.xls,.csv" class="mt-1 block w-full border rounded p-2"/>
          @error('file')<div class="text-sm text-red-600 mt-1">{{ $message }}</div>@enderror
        </div>
        <div>
          <x-label value="Índice de hoja"/>
          <input type="number" wire:model="sheet" class="mt-1 w-24 border rounded p-1" min="0"/>
          <p class="text-xs text-gray-500 mt-1">Usa 0 para la primera hoja, o 1..N (el sistema lo convierte automáticamente).</p>
        </div>
        <div class="flex items-center space-x-2">
          <x-button type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove>Procesar</span>
            <span wire:loading>Procesando…</span>
          </x-button>
          @if (!empty($rows))
            <x-button type="button" wire:click="exportCsv">Exportar CSV</x-button>
            <x-button type="button" x-data="{}" @click="if(confirm('¿Actualizar coordenadas en la BD?')) { $wire.updateDb() }">Actualizar BD</x-button>
          @endif
        </div>
      </form>

      @if (!empty($rows))
        <div class="mt-6 overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-3 py-2 text-left font-medium text-gray-700">Provincia</th>
                <th class="px-3 py-2 text-left font-medium text-gray-700">Municipio</th>
                <th class="px-3 py-2 text-left font-medium text-gray-700">Asiento Electoral</th>
                <th class="px-3 py-2 text-left font-medium text-gray-700">Recinto</th>
                <th class="px-3 py-2 text-left font-medium text-gray-700">Latitud</th>
                <th class="px-3 py-2 text-left font-medium text-gray-700">Longitud</th>
                <th class="px-3 py-2 text-left font-medium text-gray-700">precinct_id</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              @foreach ($rows as $r)
                <tr>
                  <td class="px-3 py-2">{{ $r['province'] }}</td>
                  <td class="px-3 py-2">{{ $r['municipality'] }}</td>
                  <td class="px-3 py-2">{{ $r['electoral_seat'] }}</td>
                  <td class="px-3 py-2">{{ $r['precinct'] }}</td>
                  <td class="px-3 py-2">{{ $r['latitude'] }}</td>
                  <td class="px-3 py-2">{{ $r['longitude'] }}</td>
                  <td class="px-3 py-2">{{ $r['precinct_id'] }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>
</div>
