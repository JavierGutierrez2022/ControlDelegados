<?php

namespace App\Livewire\Result;

use App\Models\ElectoralRecord;
use App\Models\Table;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class ResultChartWomen extends Component
{
    public $justicia_women;
    public $total_vote;
    public $blank_votes;
    public $null_votes;
    public $tables_counted;
    public $remaining_tables;
    public $total_tables;

    public function render()
    {
        return view('livewire.result.result-chart-women');
    }

    public function mount()
    {
        $this->calculateResults();
    }

    public function calculateResults()
    {
        $this->total_vote = $this->calculateTotalVotes();
        $this->blank_votes = $this->calculateVotePercentage('blank_votes_women');
        $this->null_votes = $this->calculateVotePercentage('null_votes_women');
        $this->tables_counted = $this->getTablesCounted();
        $this->remaining_tables = $this->calculateRemainingTables();
        $this->justicia_women = $this->getCandidateResults();
        $this->total_tables = $this->calculateTotalTables();
    }

    private function calculateTotalVotes()
    {
        $total = DB::table('electoral_records')
            ->where('state', 'ACTIVO')
            ->where('fill', 1)
            ->sum(DB::raw('valid_votes_women + blank_votes_women + null_votes_women'));

        return number_format($total, 0, ',', '.');
    }

    private function calculateVotePercentage($voteType)
    {
        $total_vote = str_replace('.', '', $this->total_vote);
        $votes = DB::table('electoral_records')
            ->where('state', 'ACTIVO')
            ->where('fill', 1)
            ->sum($voteType);

        $percentage = ($total_vote > 0) ? ($votes / $total_vote) * 100 : 0;
        return number_format(round($percentage, 2), 2, ',', '.');
    }

    private function getTablesCounted()
    {
        $counted = ElectoralRecord::where('state', 'ACTIVO')
            ->where('fill', 1)
            ->count();

        return number_format($counted, 0, ',', '.');
    }

    private function calculateRemainingTables()
    {
        $totalTables = Table::where('state', 'ACTIVO')->count();
        $countedTables = str_replace('.', '',  $this->tables_counted );

        return number_format($totalTables - $countedTables, 0, ',', '.');
    }

    private function calculateTotalTables()
    {
        $totalTables = Table::where('state', 'ACTIVO')->count();
        return number_format($totalTables, 0, ',', '.');
    }
    private function getCandidateResults()
    {
        $total_vote = str_replace('.', '', $this->total_vote);

        return DB::table('candidates')
            ->leftJoin('votes', 'candidates.id', '=', 'votes.candidate_id')
            ->join('electoral_records', 'votes.electoral_record_id', '=', 'electoral_records.id')
            ->where('candidates.state', 'ACTIVO')
            ->where('candidates.position_id', 1)
            ->where('candidates.gender', 'MUJER')
            ->where('votes.state', 'ACTIVO')
            ->where('electoral_records.fill', 1)
            ->select('candidates.*', DB::raw('SUM(votes.quantity) as quantity'))
            ->groupBy('candidates.id')
            ->get()
            ->map(function ($candidate) use ($total_vote) {
                $candidate->percentage = ($total_vote > 0) 
                    ? number_format(round(($candidate->quantity / $total_vote) * 100, 2), 2, ',', '.') 
                    : number_format(0, 2, ',', '.');
                return $candidate;
            });
    }
}
