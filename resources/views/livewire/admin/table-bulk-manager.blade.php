<div class="p-6 bg-white rounded shadow">
  <h2 class="text-2xl font-bold mb-4">Gestión masiva de mesas por recinto</h2>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
    {{-- Municipio --}}
    <div>
      <label class="block text-sm font-medium text-gray-700">Municipio</label>
      <div class="flex gap-2">
        <select
          class="mt-1 w-full border rounded p-2"
          wire:model="municipalityId">
          <option value="">-- Seleccionar --</option>
          @foreach($municipalities as $m)
            <option value="{{ $m['id'] }}">{{ $m['name'] }}</option>
          @endforeach
        </select>
      </div>
    </div>

    {{-- Recinto --}}
    <div>
      <label class="block text-sm font-medium text-gray-700">Recinto</label>
      <div class="flex gap-2">
        <select
          class="mt-1 w-full border rounded p-2"
          wire:model="electoralPrecinctId"
          {{ empty($municipalityId) ? 'disabled' : '' }}>
          <option value="">-- Seleccionar --</option>
          @foreach($precincts as $p)
            <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
          @endforeach
        </select>
      </div>
    </div>

    {{-- Acciones --}}
    <div class="flex gap-3 md:justify-end">
      <button
        class="h-10 mt-6 px-4 py-2 rounded text-white bg-sky-600 hover:bg-sky-700 disabled:opacity-50"
        wire:click="search"
        wire:loading.attr="disabled"
        wire:target="search,updatedMunicipalityId,updatedElectoralPrecinctId,loadTables">
        <span wire:loading.remove wire:target="search,updatedMunicipalityId,updatedElectoralPrecinctId,loadTables">Buscar</span>
        <span wire:loading wire:target="search,updatedMunicipalityId,updatedElectoralPrecinctId,loadTables">Cargando…</span>
      </button>

      <button
        class="h-10 mt-6 px-4 py-2 rounded text-white bg-red-600 hover:bg-red-700 disabled:opacity-50"
        wire:click="confirmRelease"
        {{ empty($electoralPrecinctId) ? 'disabled' : '' }}>
        Liberar todas las mesas del recinto
      </button>
    </div>
  </div>

  {{-- Grilla --}}
  <div class="mt-6">
    @if(empty($electoralPrecinctId))
      <p class="text-gray-500">Selecciona municipio y recinto para ver las mesas.</p>
    @else
      <div class="grid grid-cols-2 sm:grid-cols-5 md:grid-cols-7 gap-3">
        @foreach($tables as $t)
          <div class="h-16 rounded flex items-center justify-center font-semibold border
                      {{ $t['loaded'] ? 'bg-red-400 border-red-700 text-white' : 'bg-green-400 border-green-700 text-white' }}">
            {{ $t['number'] }}
          </div>
        @endforeach
      </div>
    @endif
  </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  document.addEventListener('livewire:load', () => {
    const compId = @json($this->getId()); // id del componente Livewire

    window.Livewire.on('showConfirm', () => {
      Swal.fire({
        title: '¿Liberar todas las mesas?',
        text: 'Se eliminarán las actas, votos e imágenes del recinto seleccionado.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, liberar todo',
        cancelButtonText: 'Cancelar'
      }).then((res) => {
        if (res.isConfirmed) {
          const comp = Livewire.find(compId);
          comp.call('releaseAllInPrecinct'); // <<--- Llamada directa al método PHP
          Swal.fire({
            title: 'Procesando...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
          });
        }
      });
    });

    window.Livewire.on('toast', ({type, message}) => {
      Swal.fire({
        toast:true, position:'top-end', icon:type, title:message,
        showConfirmButton:false, timer:2500, timerProgressBar:true
      });
    });
  });
</script>
@endpush