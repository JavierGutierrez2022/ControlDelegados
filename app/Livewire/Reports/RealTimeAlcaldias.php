<?php

namespace App\Livewire\Reports;

use App\Exports\ElectoralRecordsAlcaldiasExport;
use App\Models\ElectoralPrecinct;
use App\Models\ElectoralRecord;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\Table;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class RealTimeAlcaldias extends Component
{
    public ?int $provinceId = null;
    public ?int $municipalityId = null;

    public $provinces = [];
    public $municipalities = [];

    public $munCounters = ['total' => 0, 'loaded' => 0];
    public $globalCounters = ['total' => 0, 'loaded' => 0];

    public $refreshSeconds = 5;

    public $c1Photo;
    public $c2Photo;
    public $c3Photo;
    public $c4Photo;
    public $c5Photo;
    public $c6Photo;

    public int $mayorCandidatesCount = 6;
    public array $mayorCandidatesConfig = [];
    public bool $showSaveModal = false;

    public function mount(): void
    {
        $this->recalcCounters();
        $this->provinces = Province::orderBy('name')->get(['id', 'name']);
        $this->municipalities = [];

        $this->c1Photo = asset('images/rodrigo2.png');
        $this->c2Photo = asset('images/tuto2.png');
        $this->c3Photo = asset('images/SKELETON.png');
        $this->c4Photo = asset('images/SKELETON.png');
        $this->c5Photo = asset('images/SKELETON.png');
        $this->c6Photo = asset('images/SKELETON.png');

        $this->mayorCandidatesConfig = $this->defaultMayorCandidates();
    }

    public function updatedProvinceId($value): void
    {
        $this->provinceId = $value ? (int) $value : null;
        $this->municipalityId = null;
        $this->loadMunicipalities();
        $this->loadMunicipalityConfig();

        if (method_exists($this, 'recalcStats')) {
            $this->recalcStats();
        }
    }

    public function updatedMunicipalityId(): void
    {
        $this->recalcCounters();
        $this->loadMunicipalityConfig();
    }

    private function loadMunicipalities(): void
    {
        if (!$this->provinceId) {
            $this->municipalities = [];
            return;
        }

        $this->municipalities = Municipality::query()
            ->where('province_id', $this->provinceId)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])
            ->values()
            ->all();
    }

    private function defaultMayorCandidates(): array
    {
        return [
            [
                'label' => 'PDC',
                'photo' => $this->c1Photo,
                'color' => '#2563eb',
                'bg' => '#e0e7ff',
            ],
            [
                'label' => 'UCS',
                'photo' => $this->c2Photo,
                'color' => '#ef4444',
                'bg' => '#ffe4e6',
            ],
            [
                'label' => 'DEMOCRATAS',
                'photo' => $this->c3Photo,
                'color' => '#10b981',
                'bg' => '#dcfce7',
            ],
            [
                'label' => 'UNIR',
                'photo' => $this->c4Photo,
                'color' => '#f97316',
                'bg' => '#ffedd5',
            ],
            [
                'label' => 'PATRIA',
                'photo' => $this->c5Photo,
                'color' => '#8b5cf6',
                'bg' => '#ede9fe',
            ],
            [
                'label' => 'MTS',
                'photo' => $this->c6Photo,
                'color' => '#0ea5e9',
                'bg' => '#e0f2fe',
            ],
        ];
    }

    private function loadMunicipalityConfig(): void
    {
        $defaults = $this->defaultMayorCandidates();

        if (!$this->municipalityId) {
            $this->mayorCandidatesCount = 6;
            $this->mayorCandidatesConfig = $defaults;
            return;
        }

        $municipality = Municipality::select([
            'id',
            'mayor_candidates_count',
            'mayor_candidates_config',
        ])->find($this->municipalityId);

        if (!$municipality) {
            $this->mayorCandidatesCount = 6;
            $this->mayorCandidatesConfig = $defaults;
            return;
        }

        $count = (int)($municipality->mayor_candidates_count ?? 6);
        $config = $municipality->mayor_candidates_config;

        if (!is_array($config)) {
            $config = [];
        }

        $merged = [];
        for ($i = 0; $i < 6; $i++) {
            $merged[$i] = array_merge($defaults[$i], $config[$i] ?? []);
        }

        $this->mayorCandidatesCount = max(1, min(6, $count));
        $this->mayorCandidatesConfig = $merged;
    }

    protected function baseQuery()
    {
        $q = ElectoralRecord::query()
            ->with(['table.electoralPrecinct.municipality.province'])
            ->where('fill', true);

        if ($this->provinceId) {
            $q->whereRelation('table.electoralPrecinct.municipality.province', 'id', $this->provinceId);
        }

        if ($this->municipalityId) {
            $q->whereRelation('table.electoralPrecinct.municipality', 'id', $this->municipalityId);
        }

        return $q;
    }

    public function getStats(): array
    {
        $yMax = $this->computeEnabledSum();
        $q = $this->baseQuery();
        $count = max(1, min(6, (int)$this->mayorCandidatesCount));

        $candidateTotals = [];
        for ($i = 1; $i <= 6; $i++) {
            $key = "c{$i}";
            $candidateTotals[$key] = $i <= $count
                ? (int) $q->clone()->sum("first_round_candidate{$i}_votes")
                : 0;
        }

        $blancos = (int) $q->clone()->sum('first_round_blank_votes');
        $nulos = (int) $q->clone()->sum('first_round_null_votes');
        $sinUsar = (int) $q->clone()->sum('departmental_unused_ballots');

        $consumidos = array_sum($candidateTotals) + $blancos + $nulos;

        return [
            'c1' => $candidateTotals['c1'],
            'c2' => $candidateTotals['c2'],
            'c3' => $candidateTotals['c3'],
            'c4' => $candidateTotals['c4'],
            'yMax' => max(1, $yMax),
            'unused' => $sinUsar,
            'blank' => $blancos,
            'null' => $nulos,
            'total' => $yMax,
            'consumed' => $consumidos,
            'remaining' => max(0, $yMax - $consumidos),
            'c5' => $candidateTotals['c5'],
            'c6' => $candidateTotals['c6'],
        ];
    }

    protected function getMunicipalityCounters(): array
    {
        if (!$this->municipalityId) {
            return ['total' => 0, 'loaded' => 0];
        }

        $total = Table::whereHas('electoral_precinct', function ($q) {
            $q->where('municipality_id', $this->municipalityId);
        })->count();

        $loaded = ElectoralRecord::where('fill', true)
            ->whereHas('table.electoralPrecinct', function ($q) {
                $q->where('municipality_id', $this->municipalityId);
            })
            ->distinct('table_id')
            ->count('table_id');

        return ['total' => $total, 'loaded' => $loaded];
    }

    private function recalcCounters(): void
    {
        $this->globalCounters['total'] = Table::count();
        $this->globalCounters['loaded'] = ElectoralRecord::count();

        $tablesQ = Table::query()
            ->join('electoral_precincts', 'tables.electoral_precinct_id', '=', 'electoral_precincts.id')
            ->join('municipalities', 'electoral_precincts.municipality_id', '=', 'municipalities.id')
            ->join('provinces', 'municipalities.province_id', '=', 'provinces.id');

        if (!empty($this->municipalityId)) {
            $tablesQ->where('municipalities.id', $this->municipalityId);
        } elseif (!empty($this->provinceId)) {
            $tablesQ->where('provinces.id', $this->provinceId);
        }

        $this->munCounters['total'] = (clone $tablesQ)->count('tables.id');

        $recordsQ = ElectoralRecord::query()
            ->join('tables', 'electoral_records.table_id', '=', 'tables.id')
            ->join('electoral_precincts', 'tables.electoral_precinct_id', '=', 'electoral_precincts.id')
            ->join('municipalities', 'electoral_precincts.municipality_id', '=', 'municipalities.id')
            ->join('provinces', 'municipalities.province_id', '=', 'provinces.id');

        if (!empty($this->municipalityId)) {
            $recordsQ->where('municipalities.id', $this->municipalityId);
        } elseif (!empty($this->provinceId)) {
            $recordsQ->where('provinces.id', $this->provinceId);
        }

        $this->munCounters['loaded'] = (clone $recordsQ)->count('electoral_records.id');
    }

    public function exportXlsx()
    {
        $filename = 'reporte_alcaldias_' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new ElectoralRecordsAlcaldiasExport($this->provinceId, $this->municipalityId),
            $filename
        );
    }

    public function saveMunicipalityConfig(): void
    {
        if (!$this->municipalityId) {
            session()->flash('error', 'Seleccione un municipio.');
            return;
        }

        $this->validate([
            'mayorCandidatesCount' => 'required|integer|min:1|max:6',
            'mayorCandidatesConfig' => 'array',
            'mayorCandidatesConfig.*.label' => 'required|string|max:120',
            'mayorCandidatesConfig.*.photo' => 'nullable|string|max:255',
            'mayorCandidatesConfig.*.color' => 'nullable|string|max:20',
            'mayorCandidatesConfig.*.bg' => 'nullable|string|max:20',
        ]);

        $defaults = $this->defaultMayorCandidates();
        $normalized = [];

        for ($i = 0; $i < 6; $i++) {
            $normalized[$i] = array_merge($defaults[$i], $this->mayorCandidatesConfig[$i] ?? []);
        }

        Municipality::where('id', $this->municipalityId)->update([
            'mayor_candidates_count' => (int) $this->mayorCandidatesCount,
            'mayor_candidates_config' => $normalized,
        ]);

        $this->showSaveModal = true;
        $this->dispatch('alcaldias-config-saved');
    }

    private function computeEnabledSum(): int
    {
        $query = ElectoralPrecinct::query();

        if (!empty($this->municipalityId)) {
            $query->where('municipality_id', $this->municipalityId);
        } elseif (!empty($this->provinceId)) {
            $query->whereIn('municipality_id', function ($q) {
                $q->select('id')
                    ->from('municipalities')
                    ->where('province_id', $this->provinceId);
            });
        }

        return (int) ($query->sum('enabled') ?? 0);
    }

    public function render()
    {
        $stats = $this->getStats();
        $munCounters = $this->getMunicipalityCounters();

        $count = max(1, min(6, (int)$this->mayorCandidatesCount));
        $defaults = $this->defaultMayorCandidates();
        $config = $this->mayorCandidatesConfig ?: $defaults;

        $candidateCards = [];
        for ($i = 0; $i < $count; $i++) {
            $key = 'c' . ($i + 1);
            $conf = array_merge($defaults[$i], $config[$i] ?? []);
            $candidateCards[] = [
                'key' => $key,
                'label' => $conf['label'] ?? ('C' . ($i + 1)),
                'value' => $stats[$key] ?? 0,
                'color' => $conf['color'] ?? '#2563eb',
                'bg' => $conf['bg'] ?? '#e0e7ff',
                'photo' => $conf['photo'] ?? $defaults[$i]['photo'],
                'fallback' => asset('images/SKELETON.png'),
            ];
        }

        return view('livewire.reports.reporte-alcaldias', [
            'stats' => $stats,
            'provinces' => $this->provinces,
            'municipalities' => $this->municipalities,
            'munCounters' => $munCounters,
            'globalCounters' => $this->globalCounters,
            'candidateCards' => $candidateCards,
        ])->layout('layouts.app');
    }
}
