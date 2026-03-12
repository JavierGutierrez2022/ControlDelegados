{{-- resources/views/admin/precincts/import.blade.php --}}
<x-app-layout>
  <x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
      {{ __('Importar recintos desde Excel') }}
    </h2>
  </x-slot>

  <div class="py-8">
    <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
      <div class="bg-white shadow sm:rounded-lg p-6">

        @if(session('ok'))
          <div class="mb-4 p-3 rounded bg-green-100 text-green-800">
            {{ session('ok') }}
          </div>
        @endif

        @if ($errors->any())
          <div class="mb-4 p-3 rounded bg-red-100 text-red-800">
            <ul class="list-disc ml-5">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <div class="mb-4">
          <a href="{{ route('precincts.import.template') }}" class="text-blue-600 hover:underline">
            Descargar plantilla (CSV)
          </a>
        </div>

        <form action="{{ route('precincts.import.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
          @csrf

          <div>
            <x-label value="Archivo Excel (xlsx/csv/xls)"/>
            <input type="file" name="file" class="mt-1 block w-full border rounded p-2" accept=".xlsx,.xls,.csv" required>
          </div>

          <div class="flex items-center space-x-2">
            <input id="safe_delete" type="checkbox" name="safe_delete" value="1" checked>
            <label for="safe_delete" class="text-sm text-gray-700">
              No eliminar mesas que ya tengan acta (recomendado)
            </label>
          </div>

          <div class="pt-4">
            <x-button type="submit">Importar</x-button>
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
</x-app-layout>
