<?php

namespace App\Livewire\ElectoralPrecinct;

use LivewireUI\Modal\ModalComponent;

class ElectoralPrecinctSelect extends ModalComponent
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

    public $provinceId;
    public $municipalityId;

    public function mount($provinceId, $municipalityId)
    {
        $this->provinceId = $provinceId;
        $this->municipalityId = $municipalityId;
    }

    public function render()
    {
        return view('livewire.electoral-precinct.electoral-precinct-select');
    }
}
