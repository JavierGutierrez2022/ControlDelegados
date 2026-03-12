<div class="py-8" wire:poll.{{ $refreshSeconds }}s>
  <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
    <div class="bg-white shadow sm:rounded-lg p-6 space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold">Reporte Asambleistas</h1>
        <div class="flex items-center gap-2">
          <button wire:click="exportXlsx"
                  class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded shadow">
            Exportar Excel
          </button>
        </div>
      </div>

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
          <div class="text-sm text-gray-800">Total habilitados (eje maximo)</div>
          <div class="text-3xl font-extrabold text-gray-900">{{ $stats['yMax'] }}</div>
          <div class="text-sm text-gray-700 mt-3">
            Curules a distribuir:
            <span class="font-bold text-indigo-700">{{ $totalSeats }}</span>
          </div>
        </div>
      </div>

      <div class="p-4 rounded border bg-gray-50">
        <div class="text-center font-semibold mb-3">Distribucion de Asambleistas</div>
        <div class="hemicycle-wrap mb-5">
          <div class="hemicycle-track">
            @foreach($seatNodes as $seat)
              <span class="hemicycle-seat"
                    title="{{ $seat['label'] }}"
                    style="left: {{ $seat['x'] }}%; top: {{ $seat['y'] }}%; background-color: {{ $seat['color'] }};"></span>
            @endforeach
            <div class="hemicycle-hole"></div>
          </div>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
          @foreach($partyCards as $party)
            <div class="rounded border p-3 text-center bg-white">
              <div class="text-xs uppercase tracking-wide text-gray-600">{{ $party['label'] }}</div>
              <div class="text-2xl font-extrabold mt-2" style="color: {{ $party['color'] }}">
                {{ number_format($party['seats']) }}
              </div>
              <div class="text-xs text-gray-500">curules</div>
              <div class="mt-2 text-xs text-gray-600">Votos: {{ number_format($party['votes']) }}</div>
            </div>
          @endforeach
        </div>
      </div>

      <div class="grid grid-cols-1 gap-6">
        <div class="p-4 rounded border" wire:ignore>
          <div class="flex items-center justify-between mb-2">
            <span class="font-semibold">Papeletas sin usar (anfora departamental)</span>
            <span class="text-sm text-gray-600">{{ number_format($stats['unused']) }} / {{ number_format($stats['yMax']) }}</span>
          </div>
          <div class="h-16"><canvas id="barUnused"></canvas></div>
        </div>

        <div class="p-4 rounded border" wire:ignore>
          <div class="flex items-center justify-between mb-2">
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

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    function ensureChart(canvasId, cfg) {
      const el = document.getElementById(canvasId);
      if (!el) return null;
      const existing = Chart.getChart(el);
      if (existing) existing.destroy();
      return new Chart(el.getContext('2d'), cfg);
    }

    const yMax = @json($stats['yMax']);
    const vUnused = @json($stats['unused']);
    const vBlank = @json($stats['blank']);
    const vNull = @json($stats['null']);
    const COLOR_BG = '#e5e7eb';
    const BORDER = '#ffffff';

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
  </script>

  <style>
    .hemicycle-wrap {
      width: 100%;
      display: flex;
      justify-content: center;
    }

    .hemicycle-track {
      position: relative;
      width: min(860px, 100%);
      aspect-ratio: 2.15 / 1;
      border-radius: 999px 999px 0 0;
      background: linear-gradient(180deg, #f8fafc 0%, #e5e7eb 100%);
      border: 1px solid #d1d5db;
      overflow: hidden;
    }

    .hemicycle-hole {
      position: absolute;
      left: 50%;
      bottom: -28%;
      transform: translateX(-50%);
      width: 48%;
      aspect-ratio: 1 / 1;
      border-radius: 999px;
      background: #f8fafc;
      border: 1px solid #d1d5db;
      z-index: 1;
    }

    .hemicycle-seat {
      position: absolute;
      width: 24px;
      height: 24px;
      transform: translate(-50%, -50%);
      border-radius: 999px;
      border: 2px solid #ffffff;
      box-shadow: 0 2px 6px rgba(17, 24, 39, 0.25);
      z-index: 2;
    }

    @media (max-width: 640px) {
      .hemicycle-seat {
        width: 18px;
        height: 18px;
      }
    }
  </style>
</div>
