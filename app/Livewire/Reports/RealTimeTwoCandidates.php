<?php

namespace App\Livewire\Reports;

use App\Exports\ElectoralRecordsTiempoRealExport;
use App\Models\ElectoralPrecinct;
use App\Models\ElectoralRecord;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\Table;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class RealTimeTwoCandidates extends Component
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

    public function mount(): void
    {
        $this->recalcCounters();
        $this->provinces = Province::orderBy('name')->get(['id', 'name']);
        $this->municipalities = [];

        $this->c1Photo = asset('images/MARIOPNG.png');
        $this->c2Photo = asset('images/OLIVAPNG.png');
        $this->c3Photo = asset('images/SKELETON.png');
        $this->c4Photo = asset('images/SKELETON.png');
        $this->c5Photo = asset('images/SKELETON.png');
        $this->c6Photo = asset('images/SKELETON.png');
    }

    public function updatedProvinceId($value): void
    {
        $this->provinceId = $value ? (int) $value : null;
        $this->municipalityId = null;
        $this->loadMunicipalities();

        if (method_exists($this, 'recalcStats')) {
            $this->recalcStats();
        }
    }

    public function updatedMunicipalityId(): void
    {
        $this->recalcCounters();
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

        $c1 = (int) $q->clone()->sum('first_round_candidate1_votes');
        $c2 = (int) $q->clone()->sum('first_round_candidate2_votes');
        $c3 = (int) $q->clone()->sum('first_round_candidate3_votes');
        $c4 = (int) $q->clone()->sum('first_round_candidate4_votes');
        $c5 = (int) $q->clone()->sum('first_round_candidate5_votes');
        $c6 = (int) $q->clone()->sum('first_round_candidate6_votes');

        $blancos = (int) $q->clone()->sum('first_round_blank_votes');
        $nulos = (int) $q->clone()->sum('first_round_null_votes');
        $sinUsar = (int) $q->clone()->sum('departmental_unused_ballots');

        $consumidos = $c1 + $c2 + $c3 + $c4 + $c5 + $c6 + $blancos + $nulos;

        return [
            'c1' => $c1,
            'c2' => $c2,
            'c3' => $c3,
            'c4' => $c4,
            'c5' => $c5,
            'c6' => $c6,
            'yMax' => max(1, $yMax),
            'unused' => $sinUsar,
            'blank' => $blancos,
            'null' => $nulos,
            'total' => $yMax,
            'consumed' => $consumidos,
            'remaining' => max(0, $yMax - $consumidos),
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
        $filename = 'reporte_tiempo_real_' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new ElectoralRecordsTiempoRealExport($this->provinceId, $this->municipalityId),
            $filename
        );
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

        $candidateCards = [
            [
                'key' => 'c1',
                'label' => 'CDC',
                'value' => $stats['c1'] ?? 0,
                'color' => '#2563eb',
                'bg' => '#e0e7ff',
                'photo' => $this->c1Photo,
                'fallback' => asset('images/rodrigo2.png'),
            ],
            [
                'key' => 'c2',
                'label' => 'PATRIA',
                'value' => $stats['c2'] ?? 0,
                'color' => '#ef4444',
                'bg' => '#ffe4e6',
                'photo' => $this->c2Photo,
                'fallback' => asset('images/tuto2.png'),
            ],
            [
                'key' => 'c3',
                'label' => 'MTS',
                'value' => $stats['c3'] ?? 0,
                'color' => '#10b981',
                'bg' => '#dcfce7',
                'photo' => $this->c3Photo,
                'fallback' => asset('images/SKELETON.png'),
            ],
            [
                'key' => 'c4',
                'label' => 'NGP',
                'value' => $stats['c4'] ?? 0,
                'color' => '#f97316',
                'bg' => '#ffedd5',
                'photo' => $this->c4Photo,
                'fallback' => asset('images/SKELETON.png'),
            ],
            [
                'key' => 'c5',
                'label' => 'UCS',
                'value' => $stats['c5'] ?? 0,
                'color' => '#7c3aed',
                'bg' => '#ede9fe',
                'photo' => $this->c5Photo,
                'fallback' => asset('images/SKELETON.png'),
            ],
            [
                'key' => 'c6',
                'label' => 'DEMOCRATAS',
                'value' => $stats['c6'] ?? 0,
                'color' => '#0284c7',
                'bg' => '#e0f2fe',
                'photo' => $this->c6Photo,
                'fallback' => asset('images/SKELETON.png'),
            ],
        ];

        return view('livewire.reports.realtime-two-candidates', [
            'stats' => $stats,
            'provinces' => $this->provinces,
            'municipalities' => $this->municipalities,
            'munCounters' => $munCounters,
            'globalCounters' => $this->globalCounters,
            'candidateCards' => $candidateCards,
        ])->layout('layouts.app');
    }
}
