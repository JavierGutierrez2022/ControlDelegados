<?php

namespace App\Livewire\Reports;

use App\Exports\ElectoralRecordsAsambleistasExport;
use App\Models\ElectoralPrecinct;
use App\Models\ElectoralRecord;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\Table;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class RealTimeAsambleistas extends Component
{
    public ?int $provinceId = null;
    public ?int $municipalityId = null;

    public $provinces = [];
    public $municipalities = [];

    public $munCounters = ['total' => 0, 'loaded' => 0];
    public $globalCounters = ['total' => 0, 'loaded' => 0];

    public $refreshSeconds = 5;
    public int $totalSeats = 27;

    public function mount(): void
    {
        $this->recalcCounters();
        $this->provinces = Province::orderBy('name')->get(['id', 'name']);
        $this->municipalities = [];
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

    private function distributeSeatsDhondt(array $votesByParty, int $seats): array
    {
        $quotients = [];
        $partyKeys = array_keys($votesByParty);

        foreach ($votesByParty as $key => $votes) {
            for ($div = 1; $div <= $seats; $div++) {
                $quotients[] = [
                    'party' => $key,
                    'votes' => (int) $votes,
                    'quotient' => ((int) $votes) / $div,
                ];
            }
        }

        usort($quotients, function ($a, $b) use ($partyKeys) {
            if ($b['quotient'] <=> $a['quotient']) {
                return $b['quotient'] <=> $a['quotient'];
            }
            if ($b['votes'] <=> $a['votes']) {
                return $b['votes'] <=> $a['votes'];
            }
            return array_search($a['party'], $partyKeys, true) <=> array_search($b['party'], $partyKeys, true);
        });

        $distribution = array_fill_keys($partyKeys, 0);
        for ($i = 0; $i < $seats; $i++) {
            if (!isset($quotients[$i])) {
                break;
            }
            $distribution[$quotients[$i]['party']]++;
        }

        return $distribution;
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
        $filename = 'reporte_asambleistas_' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new ElectoralRecordsAsambleistasExport($this->provinceId, $this->municipalityId),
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

        $parties = [
            ['key' => 'c1', 'label' => 'PDC', 'votes' => $stats['c1'] ?? 0, 'color' => '#1d4ed8'],
            ['key' => 'c2', 'label' => 'UCS', 'votes' => $stats['c2'] ?? 0, 'color' => '#dc2626'],
            ['key' => 'c3', 'label' => 'DEMOCRATAS', 'votes' => $stats['c3'] ?? 0, 'color' => '#059669'],
            ['key' => 'c4', 'label' => 'UNIR', 'votes' => $stats['c4'] ?? 0, 'color' => '#ea580c'],
            ['key' => 'c5', 'label' => 'PATRIA', 'votes' => $stats['c5'] ?? 0, 'color' => '#7c3aed'],
            ['key' => 'c6', 'label' => 'MTS', 'votes' => $stats['c6'] ?? 0, 'color' => '#0284c7'],
        ];

        $distribution = $this->distributeSeatsDhondt(
            collect($parties)->mapWithKeys(fn ($p) => [$p['key'] => (int) $p['votes']])->all(),
            $this->totalSeats
        );

        $partyCards = collect($parties)->map(function ($party) use ($distribution) {
            $party['seats'] = (int) ($distribution[$party['key']] ?? 0);
            return $party;
        })->all();

        $seatNodes = [];
        foreach ($partyCards as $party) {
            for ($i = 0; $i < $party['seats']; $i++) {
                $seatNodes[] = [
                    'label' => $party['label'],
                    'color' => $party['color'],
                ];
            }
        }
        while (count($seatNodes) < $this->totalSeats) {
            $seatNodes[] = [
                'label' => 'SIN ASIGNAR',
                'color' => '#9ca3af',
            ];
        }

        $seatCount = count($seatNodes);
        $outerCount = (int) ceil($seatCount / 2);
        $innerCount = $seatCount - $outerCount;
        $startAngle = 168;
        $endAngle = 12;

        for ($idx = 0; $idx < $seatCount; $idx++) {
            $isOuter = $idx < $outerCount;
            $pos = $isOuter ? $idx : ($idx - $outerCount);
            $countInRow = $isOuter ? $outerCount : max(1, $innerCount);
            $step = $countInRow > 1 ? (($startAngle - $endAngle) / ($countInRow - 1)) : 0;
            $angle = $startAngle - ($pos * $step);
            $rad = deg2rad($angle);

            // Dos filas en el hemiciclo: exterior e interior
            $radius = $isOuter ? 46 : 37;
            $seatNodes[$idx]['x'] = 50 + ($radius * cos($rad));
            $seatNodes[$idx]['y'] = 78 - ($radius * sin($rad));
        }

        return view('livewire.reports.reporte-asambleistas', [
            'stats' => $stats,
            'provinces' => $this->provinces,
            'municipalities' => $this->municipalities,
            'munCounters' => $munCounters,
            'globalCounters' => $this->globalCounters,
            'partyCards' => $partyCards,
            'totalSeats' => $this->totalSeats,
            'seatNodes' => $seatNodes,
        ])->layout('layouts.app');
    }
}
