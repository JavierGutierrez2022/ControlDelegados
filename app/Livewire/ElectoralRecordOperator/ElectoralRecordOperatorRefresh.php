<?php

namespace App\Livewire\ElectoralRecordOperator;

use Livewire\Component;

class ElectoralRecordOperatorRefresh extends Component
{
    public function refreshTable()
    {
        $this->dispatch('pg:eventRefresh-ElectoralRecordOperator');
    }

    public function render()
    {
        return view('livewire.electoral-record-operator.electoral-record-operator-refresh');
    }
}
