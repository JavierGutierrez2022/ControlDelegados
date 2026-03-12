<?php

namespace App\Livewire\ElectoralRecordChecker;

use Livewire\Component;

class ElectoralRecordCheckerRefresh extends Component
{
    public function refreshTable()
    {
        $this->dispatch('pg:eventRefresh-ElectoralRecordChecker');
    }

    public function render()
    {
        return view('livewire.electoral-record-checker.electoral-record-checker-refresh');
    }
}
