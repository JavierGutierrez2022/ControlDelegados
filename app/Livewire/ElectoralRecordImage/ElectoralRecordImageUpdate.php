<?php

namespace App\Livewire\ElectoralRecordImage;

use App\Models\ElectoralRecord;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;
use LivewireUI\Modal\ModalComponent;
use Illuminate\Support\Str;
use Jantinnerezo\LivewireAlert\LivewireAlert;

class ElectoralRecordImageUpdate extends ModalComponent
{
    use WithFileUploads;
    use LivewireAlert;

    public $electoralRecord;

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

    public function mount($electoralRecordId)
    {
        $this->electoralRecord = ElectoralRecord::find($electoralRecordId);
        $this->table = $this->electoralRecord->table;
        $this->electoralPrecinct = $this->table->electoral_precinct;
        $this->municipality = $this->electoralPrecinct->municipality;
        $this->province = $this->municipality->province;
    }

    protected $rules = [
        'image' => 'required|image|max:20280', // Validaciones: máximo 20MB
    ];

    public function save()
    {
        if (!is_null($this->image)) {
            $this->validate();
            $slug = Str::uuid();
            $this->electoralRecord->update([
                //'table_id' => $this->tableId,
                'image' => $slug . '.png',
                'slug' => $slug
            ]);

            $this->image->storeAs('uploads', $this->electoralRecord->slug . '.png', 'public');

            $this->closeModal();
            $this->dispatch('refresh-tables');
            $this->dispatch('pg:eventRefresh-ElectoralRecordImage');
        } else {
            $this->confirm('CARGAR IMAGEN', [
                'html' => 'Debe seleccionar la nueva imagen antes de continuar',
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
        return view('livewire.electoral-record.electoral-record-image-update');
    }
}
