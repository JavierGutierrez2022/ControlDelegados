<?php

namespace App\Livewire\Table;

use App\Models\ElectoralRecord;
use App\Models\Table;
use Livewire\Attributes\On;
use LivewireUI\Modal\ModalComponent;

class TableSelect extends ModalComponent
{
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

    public $tableIds;
    public $tables;
    public $provinceId;
    public $municipalityId;
    public $electoralPrecinctId;

    public function mount($provinceId, $municipalityId, $electoralPrecinctId)
    {
        $this->provinceId = $provinceId;
        $this->municipalityId = $municipalityId;
        $this->electoralPrecinctId = $electoralPrecinctId;
        /* $this->tables = Table::where('electoral_precinct_id', $this->electoralPrecinctId)->get(); */

        $this->tables = Table::where('electoral_precinct_id', $this->electoralPrecinctId)
            ->orderByRaw('CAST(table_number AS UNSIGNED) ASC')
            ->get();

        $this->updateTables();
    }

    #[On('refresh-tables')]
    public function updateTables()
    {
        $this->tableIds = ElectoralRecord::pluck('table_id')->toArray();
    }

    

    public function render()
    {
        return view('livewire.table.table-select');
    }
}
