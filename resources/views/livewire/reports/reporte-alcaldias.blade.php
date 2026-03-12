<div class="py-8" wire:poll.{{ $refreshSeconds }}s>
  <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
    <div class="bg-white shadow sm:rounded-lg p-6 space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold">Resultado Subnacionales Alcaldías Tarija</h1>
        <div class="flex items-center gap-2">
          <button wire:click="exportXlsx"
                  class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded shadow">
            Exportar Excel
          </button>
        </div>
      </div>

      {{-- Filtros --}}
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="h-full">
          <x-label value="Provincia" />
          <select class="w-full border rounded p-2"
                  wire:model="provinceId"
                  wire:key="province-{{ $provinceId }}">
            <option value="">-- Todas --</option>
            @foreach($provinces as $p)
              <option value="{{ $p->id }}">{{ $p->name }}</option>
            @endforeach
          </select>
        </div>

        <div class="h-full">
          <x-label value="Municipio" />
          <select class="w-full border rounded p-2"
                  wire:model="municipalityId"
                  wire:key="municipality-{{ $provinceId }}-{{ $municipalityId }}"
                  {{ empty($provinceId) ? 'disabled' : '' }}>
            <option value="">-- Todos --</option>
            @foreach($municipalities as $m)
              <option value="{{ $m['id'] }}">{{ $m['name'] }}</option>
            @endforeach
          </select>
        </div>
      </div>

      @if(!empty($municipalityId))
        <div class="p-4 rounded border bg-gray-50 space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm font-semibold text-gray-800">Configuración de alcaldes por municipio</div>
            <button wire:click="saveMunicipalityConfig"
                    class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded shadow">
              Guardar configuración
            </button>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <x-label value="Cantidad de candidatos (1 a 6)" />
              <select class="w-full border rounded p-2" wire:model="mayorCandidatesCount">
                @for($i = 1; $i <= 6; $i++)
                  <option value="{{ $i }}">{{ $i }}</option>
                @endfor
              </select>
              @error('mayorCandidatesCount') <div class="text-xs text-red-700 mt-1">{{ $message }}</div> @enderror
            </div>
          </div>

          @php
            $palette = [
              ['label' => 'Azul', 'color' => '#2563eb', 'bg' => '#e0e7ff'],
              ['label' => 'Rojo', 'color' => '#ef4444', 'bg' => '#ffe4e6'],
              ['label' => 'Verde', 'color' => '#10b981', 'bg' => '#dcfce7'],
              ['label' => 'Naranja', 'color' => '#f97316', 'bg' => '#ffedd5'],
              ['label' => 'Morado', 'color' => '#8b5cf6', 'bg' => '#ede9fe'],
              ['label' => 'Celeste', 'color' => '#0ea5e9', 'bg' => '#e0f2fe'],
              ['label' => 'Gris', 'color' => '#6b7280', 'bg' => '#f3f4f6'],
              ['label' => 'Negro', 'color' => '#111827', 'bg' => '#e5e7eb'],
            ];
          @endphp

          <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @for($i = 0; $i < (int)$mayorCandidatesCount; $i++)
              <div class="p-3 rounded border bg-white space-y-2">
                <div class="text-sm font-semibold text-gray-700">Candidato {{ $i + 1 }}</div>

                <div>
                  <x-label value="Etiqueta" />
                  <input type="text" class="w-full border rounded p-2"
                         wire:model.defer="mayorCandidatesConfig.{{ $i }}.label" />
                  @error("mayorCandidatesConfig.$i.label") <div class="text-xs text-red-700 mt-1">{{ $message }}</div> @enderror
                </div>

                <div>
                  <x-label value="Foto (URL o ruta)" />
                  <input type="text" class="w-full border rounded p-2"
                         wire:model.defer="mayorCandidatesConfig.{{ $i }}.photo" />
                  @error("mayorCandidatesConfig.$i.photo") <div class="text-xs text-red-700 mt-1">{{ $message }}</div> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <x-label value="Color" />
                    <select class="w-full border rounded p-2"
                            wire:model.defer="mayorCandidatesConfig.{{ $i }}.color">
                      @foreach($palette as $p)
                        <option value="{{ $p['color'] }}">{{ $p['label'] }} ({{ $p['color'] }})</option>
                      @endforeach
                    </select>
                  </div>
                  <div>
                    <x-label value="Fondo" />
                    <select class="w-full border rounded p-2"
                            wire:model.defer="mayorCandidatesConfig.{{ $i }}.bg">
                      @foreach($palette as $p)
                        <option value="{{ $p['bg'] }}">{{ $p['label'] }} ({{ $p['bg'] }})</option>
                      @endforeach
                    </select>
                  </div>
                </div>

                <div class="flex items-center gap-2">
                  <div class="h-6 w-6 rounded-full border"
                       style="background-color: {{ $mayorCandidatesConfig[$i]['color'] ?? '#2563eb' }};"></div>
                  <div class="h-6 w-6 rounded border"
                       style="background-color: {{ $mayorCandidatesConfig[$i]['bg'] ?? '#e0e7ff' }};"></div>
                  <div class="text-xs text-gray-500">Vista previa</div>
                </div>
              </div>
            @endfor
          </div>
        </div>
      @endif

      @php
        $counters = empty($provinceId) ? $globalCounters : $munCounters;
      @endphp

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="p-4 rounded bg-indigo-50 border border-indigo-100">
          <div class="text-sm text-indigo-800 font-semibold">
            {{ empty($provinceId) ? 'Mesas (Global)' : 'Mesas del municipio' }}
          </div>

          @php
            $total   = (int)($counters['total']  ?? 0);
            $loaded  = (int)($counters['loaded'] ?? 0);
            $missing = max(0, $total - $loaded);
            $percent = $total > 0 ? round(($loaded / $total) * 100, 2) : 0;
            $barColor = $percent < 50 ? '#ef4444' : ($percent < 80 ? '#f59e0b' : '#10b981');
          @endphp

          <div class="grid grid-cols-2 gap-6 mt-3">
            <div>
              <div class="text-xs text-indigo-700">Total</div>
              <div class="text-2xl font-extrabold text-indigo-900">{{ number_format($total) }}</div>
            </div>
            <div class="text-right">
              <div class="text-xs text-red-700">Faltantes</div>
              <div class="text-2xl font-extrabold text-red-900">{{ number_format($missing) }}</div>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-6 mt-4 items-center">
            <div>
              <div class="text-xs text-green-700">Cargadas</div>
              <div class="text-2xl font-extrabold text-green-900">{{ number_format($loaded) }}</div>
            </div>
            <div>
              <div class="flex justify-between items-center mb-1">
                <span class="text-xs text-gray-700">Avance</span>
                <span class="text-sm font-semibold text-gray-800">{{ $percent }}%</span>
              </div>
              <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden min-w-[120px]">
                <div class="h-3 rounded-full transition-all duration-500"
                     style="width: {{ $percent }}%; background-color: {{ $barColor }};"></div>
              </div>
            </div>
          </div>
        </div>

        <div class="p-4 rounded bg-gray-50">
          <div class="text-sm text-gray-800">Total habilitados (eje máximo)</div>
          <div id="counterMax" class="text-3xl font-extrabold text-gray-900">{{ $stats['yMax'] }}</div>
        </div>
      </div>

      {{-- Donas por candidato --}}
      <div class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-6 gap-6">
        @foreach($candidateCards as $card)
          <div class="p-4 rounded border" wire:ignore>
            <div class="text-center font-semibold mb-2">{{ $card['label'] }}</div>
            <div class="flex flex-col md:flex-row items-center gap-6">
              <div class="shrink-0">
                <img
                  src="{{ $card['photo'] }}"
                  alt="{{ $card['label'] }}"
                  class="h-40 w-40 rounded-full object-cover ring-2 ring-gray-200 shadow-sm"
                  onerror="this.src='{{ $card['fallback'] }}'">
              </div>
              <div class="grow h-64 w-full">
                <canvas id="donut-{{ $card['key'] }}" class="w-full h-full"></canvas>
              </div>
            </div>
          </div>
        @endforeach
      </div>

      {{-- Barras horizontales: Sin usar / Blancos / Nulos --}}
      <div class="grid grid-cols-1 gap-6">
        <div class="p-4 rounded border" wire:ignore>
          <div class="flex items-center justify-between mb-2">
            <span class="font-semibold">Papeletas sin usar (ánfora departamental)</span>
            <span class="text-sm text-gray-600">{{ number_format($stats['unused']) }} / {{ number_format($stats['yMax']) }}</span>
          </div>
          <div class="h-16"><canvas id="barUnused"></canvas></div>
        </div>

        <div class="p-4 rounded border" wire:ignore>
          <div class="flex items-center justify_between mb-2">
            <span class="font-semibold">Votos en blanco</span>
            <span class="text-sm text-gray-600">{{ number_format($stats['blank']) }} / {{ number_format($stats['yMax']) }}</span>
          </div>
          <div class="h-16"><canvas id="barBlank"></canvas></div>
        </div>

        <div class="p-4 rounded border" wire:ignore>
          <div class="flex items-center justify-between mb-2">
            <span class="font-semibold">Votos nulos</span>
            <span class="text-sm text-gray-600">{{ number_format($stats['null']) }} / {{ number_format($stats['yMax']) }}</span>
          </div>
          <div class="h-16"><canvas id="barNull"></canvas></div>
        </div>
      </div>
    </div>
  </div>

  <x-dialog-modal wire:model.live="showSaveModal" maxWidth="sm">
    <x-slot name="title">
      Configuración guardada
    </x-slot>

    <x-slot name="content">
      Los cambios de alcaldías para este municipio se guardaron correctamente.
    </x-slot>

    <x-slot name="footer">
      <x-secondary-button wire:click="$set('showSaveModal', false)">
        Cerrar
      </x-secondary-button>
    </x-slot>
  </x-dialog-modal>

  <script>
    document.addEventListener('livewire:init', () => {
      Livewire.on('alcaldias-config-saved', () => {
        setTimeout(() => {
          if (typeof @this !== 'undefined') {
            @this.set('showSaveModal', false);
          }
        }, 4000);
      });
    });
  </script>

  @php
    $chartCandidates = collect($candidateCards)->map(fn ($c) => [
      'id' => $c['key'],
      'value' => $c['value'] ?? 0,
      'color' => $c['color'] ?? '#2563eb',
      'label' => $c['label'] ?? '',
    ])->values();
  @endphp

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    function ensureChart(canvasId, cfg) {
      const el = document.getElementById(canvasId);
      if (!el) return null;
      const existing = Chart.getChart(el);
      if (existing) existing.destroy();
      return new Chart(el.getContext('2d'), cfg);
    }

    const yMax   = @json($stats['yMax']);
    const vUnused= @json($stats['unused']);
    const vBlank = @json($stats['blank']);
    const vNull  = @json($stats['null']);
    const candidates = @json($chartCandidates);

    const COLOR_LIBRES = '#d1d5db';
    const RING_BORDER  = '#ffffff';
    const COLOR_BG     = '#e5e7eb';
    const BORDER       = '#ffffff';

    const CenterText = {
      id: 'centerText',
      beforeDraw(chart, _args, opts) {
        const {ctx, chartArea} = chart;
        if (!chartArea) return;
        const {width, height} = chartArea;
        ctx.save();
        ctx.font = `bold ${Math.min(width, height) * 0.18}px ui-sans-serif, system-ui`;
        ctx.fillStyle = '#111827';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(`${opts.value ?? 0}%`, chart.width/2, chart.height/2);
        ctx.restore();
      }
    };

    function porcentaje(ocupadas, max) {
      if (!max || max <= 0) return 0;
      return Math.round((ocupadas / max) * 100);
    }

    function renderDonut(canvasId, ocupadas, max, colorOcupadas) {
      const libres = Math.max(0, max - Math.max(0, ocupadas));
      const pct    = porcentaje(ocupadas, max);

      const cfg = {
        type: 'doughnut',
        data: {
          labels: ['Ocupadas', 'Libres'],
          datasets: [{
            data: [ocupadas, libres],
            backgroundColor: [colorOcupadas, COLOR_LIBRES],
            borderColor: RING_BORDER,
            borderWidth: 2,
            hoverOffset: 2,
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '75%',
          rotation: -90 * Math.PI/180,
          plugins: {
            legend: { display: false },
            tooltip: { enabled: true },
            centerText: { value: pct }
          },
          animation: { duration: 250 }
        },
        plugins: [CenterText]
      };

      ensureChart(canvasId, cfg);
    }

    candidates.forEach(({id, value, color}) => {
      renderDonut(`donut-${id}`, value, yMax, color);
    });

    function renderSingleBar(canvasId, value, max, color) {
      const rest = Math.max(0, (max || 0) - Math.max(0, value));

      const cfg = {
        type: 'bar',
        data: {
          labels: [''],
          datasets: [
            {
              label: 'Cantidad',
              data: [value],
              backgroundColor: color,
              borderColor: BORDER,
              borderWidth: 1,
              barThickness: 18,
            },
            {
              label: 'Resto',
              data: [rest],
              backgroundColor: COLOR_BG,
              borderColor: BORDER,
              borderWidth: 1,
              barThickness: 18,
            }
          ]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            x: {
              stacked: true,
              beginAtZero: true,
              suggestedMax: Math.max(1, max || 1),
              grid: { display: false },
              ticks: { callback: v => Intl.NumberFormat().format(v) }
            },
            y: {
              stacked: true,
              grid: { display: false },
              ticks: { display: false }
            }
          },
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: (ctx) => {
                  const val = ctx.parsed.x || 0;
                  return `${ctx.dataset.label}: ${Intl.NumberFormat().format(val)}`;
                }
              }
            }
          },
          animation: { duration: 250 }
        }
      };

      ensureChart(canvasId, cfg);
    }

    renderSingleBar('barUnused', vUnused, yMax, '#0ea5e9');
    renderSingleBar('barBlank',  vBlank,  yMax, '#f59e0b');
    renderSingleBar('barNull',   vNull,   yMax, '#ef4444');

    setTimeout(() => {
      const ids = [...candidates.map(c => `donut-${c.id}`), 'barUnused', 'barBlank', 'barNull'];
      ids.forEach(id => Chart.getChart(document.getElementById(id))?.resize());
    }, 120);
  </script>
</div>
