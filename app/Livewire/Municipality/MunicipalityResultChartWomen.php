<?php

namespace App\Livewire\Municipality;

use App\Models\Municipality;
use App\Models\ElectoralRecord;
use App\Models\Table;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

class MunicipalityResultChartWomen extends Component
{
    public function render()
    {
        return view('livewire.municipality.municipality-result-chart-women');
    }
    public $groupedData;
    public $justicia_women;
    public $total_vote;
    public $blank_votes;
    public $null_votes;
    public $quantity;
    public $percentage;
    public $tables_counted;
    public $remaining_tables;
    public $votes = [];
    public $municipalities;
    public $municipality_id;
    public $municipality_name;
    public $total_tables;
    public $total_vote_;

    public function mount()
    {
        $this->municipalities = Municipality::all();
    }
    private function calculateTotalVotes($field)
    {
        return DB::table('electoral_records')
            ->join('tables', 'tables.id', '=', 'electoral_records.table_id')
            ->join('electoral_precincts', 'electoral_precincts.id', '=', 'tables.electoral_precinct_id')
            ->join('municipalities', 'municipalities.id', '=', 'electoral_precincts.municipality_id')
            ->where('electoral_records.state', 'ACTIVO')
            ->where('electoral_records.fill', '1')
            ->where('municipalities.id', $this->municipality_id)
            ->sum($field);
    }

    private function calculatePercentage($part, $total)
    {
        return $total > 0 ? round(($part / $total) * 100, 2) : 0;
    }

    private function formatNumber($number, $decimals = 0)
    {
        return number_format($number, $decimals, ',', '.');
    }

    private function fetchVoteResults()
    {
        return Municipality::query()
            ->join('electoral_precincts', 'municipalities.id', '=', 'electoral_precincts.municipality_id')
            ->join('tables', 'electoral_precincts.id', '=', 'tables.electoral_precinct_id')
            ->join('electoral_records', 'tables.id', '=', 'electoral_records.table_id')
            ->join('votes', 'electoral_records.id', '=', 'votes.electoral_record_id')
            ->join('candidates', 'votes.candidate_id', '=', 'candidates.id')
            ->where('municipalities.id', $this->municipality_id)
            ->where('candidates.state', 'ACTIVO')
            ->where('candidates.position_id', 1)
            ->where('candidates.gender', 'MUJER')
            ->where('votes.state', 'ACTIVO')
            ->where('electoral_records.fill', 1)
            ->select('candidates.*', DB::raw('SUM(votes.quantity) as quantity'))
            ->groupBy('candidates.id')
            ->get()
            ->map(function ($candidate) {
                $candidate->percentage = $this->formatNumber(
                    $this->calculatePercentage($candidate->quantity, $this->total_vote),
                    2
                );
                return $candidate;
            });
    }

    public function vote_total()
    {
        $this->municipality_name = Municipality::find($this->municipality_id);

	$this->total_vote = $this->calculateTotalVotes(DB::raw('electoral_records.valid_votes_women + electoral_records.blank_votes_women + electoral_records.null_votes_women'));
        $this->total_vote_ = $this->formatNumber(($this->total_vote), 0);

        $blank_votes = $this->calculateTotalVotes('electoral_records.blank_votes_women');
        $this->blank_votes = $this->formatNumber($this->calculatePercentage($blank_votes, $this->total_vote), 2);

        $null_votes = $this->calculateTotalVotes('electoral_records.null_votes_women');
        $this->null_votes = $this->formatNumber($this->calculatePercentage($null_votes, $this->total_vote), 2);

        $tables_counted = ElectoralRecord::where('electoral_records.state', 'ACTIVO')
            ->join('tables', 'tables.id', '=', 'electoral_records.table_id')
            ->join('electoral_precincts', 'electoral_precincts.id', '=', 'tables.electoral_precinct_id')
            ->join('municipalities', 'municipalities.id', '=', 'electoral_precincts.municipality_id')
            ->where('electoral_records.fill', '1')
            ->where('municipalities.id', $this->municipality_id)
            ->count();
        $this->tables_counted = $this->formatNumber($tables_counted);

        $remaining_tables = Table::where('tables.state', 'ACTIVO')
            ->join('electoral_precincts', 'electoral_precincts.id', '=', 'tables.electoral_precinct_id')
            ->join('municipalities', 'municipalities.id', '=', 'electoral_precincts.municipality_id')
            ->where('municipalities.id', $this->municipality_id)
            ->count();
        $this->remaining_tables = $this->formatNumber($remaining_tables - $tables_counted);

        $this->justicia_women = $this->fetchVoteResults();

        $total_tables = Table::where('tables.state', 'ACTIVO')
            ->join('electoral_precincts', 'electoral_precincts.id', '=', 'tables.electoral_precinct_id')
            ->join('municipalities', 'municipalities.id', '=', 'electoral_precincts.municipality_id')
            ->where('municipalities.id', $this->municipality_id)
            ->count();;
        $this->total_tables = $this->formatNumber($total_tables);
    }
}
