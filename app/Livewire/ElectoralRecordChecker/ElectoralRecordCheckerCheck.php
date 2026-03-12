<?php

namespace App\Livewire\ElectoralRecordChecker;

use App\Models\Candidate;
use App\Models\ElectoralRecord;
use App\Models\Vote;
use Livewire\Component;
use LivewireUI\Modal\ModalComponent;

class ElectoralRecordCheckerCheck extends ModalComponent
{
    public static function modalMaxWidth(): string
    {
        return '7xl';
    }

    public static function closeModalOnClickAway(): bool
    {
        return false;
    }

    public static function closeModalOnEscape(): bool
    {
        return true;
    }

    public static function destroyOnClose(): bool
    {
        return true;
    }
    public $candidate1;
    public $candidate2;
    public $electoralRecord;
    public $candidates;
    public $province;
    public $municipality;
    public $electoralPrecinct;
    public $table;
    public $image;

    public $code;
    public $qualified_electors;
    public $ballots_in_departmental_amphora;
    public $departmental_unused_ballots;

    public $candidate1_votes;
    public $candidate2_votes;
    public $blank_votes;
    public $null_votes;

    public $valid_votes_women;
    public $blank_votes_women;
    public $null_votes_women;

    public $valid_votes_men;
    public $blank_votes_men;
    public $null_votes_men;

    public $observed;

    public $candidateQuantities = [];

        public function mount($electoralRecordId)
        {
            $this->electoralRecord = ElectoralRecord::find($electoralRecordId);
            $this->table = $this->electoralRecord->table;
            $this->electoralPrecinct = $this->table->electoral_precinct;
            $this->municipality = $this->electoralPrecinct->municipality;
            $this->province = $this->municipality->province;

            // Campos del acta
            $this->code = $this->electoralRecord->code;
            $this->qualified_electors = $this->electoralRecord->qualified_electors;
            $this->ballots_in_departmental_amphora = $this->electoralRecord->ballots_in_departmental_amphora;
            $this->departmental_unused_ballots = $this->electoralRecord->departmental_unused_ballots;

            // --- NUEVO: votos 2 candidatos + blancos / nulos ---
            // Si ya los guardas en electoral_records, léelos de ahí:
            $this->candidate1_votes = (int) ($this->electoralRecord->candidate1_votes ?? 0);
            $this->candidate2_votes = (int) ($this->electoralRecord->candidate2_votes ?? 0);
            $this->blank_votes      = (int) ($this->electoralRecord->blank_votes ?? 0);
            $this->null_votes       = (int) ($this->electoralRecord->null_votes ?? 0);

            // Si aún tienes votos en la tabla votes, toma los dos primeros como respaldo:
            if ($this->candidate1_votes === 0 && $this->candidate2_votes === 0) {
                $votes = Vote::where('electoral_record_id', $this->electoralRecord->id)
                    ->orderBy('id')
                    ->pluck('quantity')
                    ->toArray();
                $this->candidate1_votes = (int)($votes[0] ?? 0);
                $this->candidate2_votes = (int)($votes[1] ?? 0);
            }
            // --- /NUEVO ---

            // (si aún muestras los bloques mujeres/hombres, también los cargas)
            $this->valid_votes_women = $this->electoralRecord->valid_votes_women;
            $this->blank_votes_women = $this->electoralRecord->blank_votes_women;
            $this->null_votes_women  = $this->electoralRecord->null_votes_women;

            $this->valid_votes_men = $this->electoralRecord->valid_votes_men;
            $this->blank_votes_men = $this->electoralRecord->blank_votes_men;
            $this->null_votes_men  = $this->electoralRecord->null_votes_men;

            $this->observed = (bool) $this->electoralRecord->observed;

            $this->candidates = Candidate::where('position_id', 1)->get();
            $this->candidate1 = $this->candidates[0] ?? null;
            $this->candidate2 = $this->candidates[1] ?? null;
            $this->updateQuantityCandidates();
        }


    public function updateQuantityCandidates()
    {
        $count = 1;
        foreach (Vote::where('electoral_record_id', $this->electoralRecord->id)->get() as $vote) {
            $this->candidateQuantities[$count] = $vote->quantity;
            $count++;
        }
    }

    public function message($title, $content)
    {
        $this->confirm($title, [
            'html' => $content,
            'icon' => 'error',
            'toast' => false,
            'position' => 'center',
            'showConfirmButton' => true,
            'showCancelButton' => false,
            'cancelButtonText' => 'Cancelar',
            'confirmButtonText' => 'Corregir',
            'onConfirmed' => 'confirmed',
        ]);
    }

    public function verifyElectoralRecord()
    {
        $this->electoralRecord->update([
            'verified' => true
        ]);
        $this->closeModal();
        $this->dispatch('pg:eventRefresh-ElectoralRecordChecker');
    }

    public function removeElectoralRecordVerification()
    {
        $this->electoralRecord->update([
            'verified' => false
        ]);
        $this->closeModal();
        $this->dispatch('pg:eventRefresh-ElectoralRecordChecker');
    }

    public function render()
    {
        return view('livewire.electoral-record-checker.electoral-record-checker-check');
    }

    public function getValidVotesProperty()
    {
        return (int)$this->candidate1_votes + (int)$this->candidate2_votes;
    }
}
