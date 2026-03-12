<div class="py-8">
  <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
    <div class="bg-white shadow sm:rounded-lg p-6">

      <h1 class="text-2xl font-bold mb-4">Importar recintos desde Excel</h1>

      @if(session('ok'))
        <div class="mb-4 p-3 rounded bg-green-100 text-green-800">
          {{ session('ok') }}
        </div>
      @endif

      @error('file')
        <div class="mb-3 p-2 rounded bg-red-100 text-red-800 text-sm">{{ $message }}</div>
      @enderror

      <div class="mb-4">
        <a href="{{ route('precincts.import.template') }}" class="text-blue-600 hover:underline">
          Descargar plantilla (CSV)
        </a>
      </div>

      <form wire:submit.prevent="import" class="space-y-4">
        <div>
          <x-label value="Archivo Excel (xlsx/csv/xls)"/>
          <input type="file"
                 wire:model="file"
                 class="mt-1 block w-full border rounded p-2"
                 accept=".xlsx,.xls,.csv">
          @if ($file)
            <p class="text-xs text-gray-500 mt-1">Archivo cargado: {{ $file->getClientOriginalName() }}</p>
          @endif
        </div>

        <div class="flex items-center space-x-2">
          <input id="safe_delete" type="checkbox" wire:model="safeDelete">
          <label for="safe_delete" class="text-sm text-gray-700">
            No eliminar mesas que ya tengan acta (recomendado)
          </label>
        </div>

        <div class="pt-4">
          <x-button type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove>Importar</span>
            <span wire:loading>Procesando…</span>
          </x-button>
        </div>
      </form>

      <hr class="my-6">

      <p class="text-sm text-gray-600">
        <strong>Cabeceras requeridas:</strong> precinct_id, habilitados, deshabilitados, cantidad_mesas.<br>
        Los valores vacíos se tomarán como 0.
      </p>
    </div>
  </div>
</div>
