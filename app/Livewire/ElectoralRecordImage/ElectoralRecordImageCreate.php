<?php

namespace App\Livewire\ElectoralRecordImage;

use App\Models\ElectoralPrecinct;
use App\Models\ElectoralRecord;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\Table;
use App\Models\Vote;
use Livewire\Features\SupportFileUploads\WithFileUploads;
use LivewireUI\Modal\ModalComponent;
use Illuminate\Support\Str;
use Jantinnerezo\LivewireAlert\LivewireAlert;

class ElectoralRecordImageCreate extends ModalComponent
{
    use WithFileUploads;
    use LivewireAlert;

    public $provinceId;
    public $province;
    public $municipalityId;
    public $municipality;
    public $electoralPrecinctId;
    public $electoralPrecinct;
    public $tableId;
    public $table;
    public $image;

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

    public function mount($provinceId, $municipalityId, $electoralPrecinctId, $tableId)
    {
        $this->provinceId = $provinceId;
        $this->province = Province::find($this->provinceId);
        $this->municipalityId = $municipalityId;
        $this->municipality = Municipality::find($this->municipalityId);
        $this->electoralPrecinctId = $electoralPrecinctId;
        $this->electoralPrecinct = ElectoralPrecinct::find($this->electoralPrecinctId);
        $this->table = Table::find($tableId);
        $this->tableId = $this->table->id;
    }

    protected $rules = [
        'image' => 'required|image',
        //'table_id'
    ];

    public function save()
    {
        $this->validate();
        if (ElectoralRecord::where('table_id', $this->table->id)->count() <= 0) {
            $slug = Str::uuid();
            $electoralRecord = ElectoralRecord::create([
                'table_id' => $this->tableId,
                'image' => $slug . '.png',
                'code' => null,
                'qualified_electors' => 0,
                'ballots_in_departmental_amphora' => 0,
                'departmental_unused_ballots' => 0,
                'valid_votes_women' => 0,
                'blank_votes_women' => 0,
                'null_votes_women' => 0,
                'valid_votes_men' => 0,
                'blank_votes_men' => 0,
                'null_votes_men' => 0,
                'slug' => $slug
            ]);

            for ($i = 1; $i <= 6; $i++) {
                Vote::create([
                    'candidate_id' => $i,
                    'electoral_record_id' => $electoralRecord->id,
                    'quantity' => 0,
                    'state' => 'ACTIVO',
                    'slug' => Str::uuid(),
                ]);
            }

            $this->image->storeAs('uploads', $slug . '.png', 'public');

            $this->closeModal();
            $this->dispatch('refresh-tables');
            $this->dispatch('pg:eventRefresh-ElectoralRecordImage');
        } else {
            $this->confirm('Acta asignada', [
                'html' => 'Ya se posee un acta electoral para esa mesa, por favor recargue la pagina',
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
    }

    public function render()
    {
        return view('livewire.electoral-record.electoral-record-image-create');
    }
}
