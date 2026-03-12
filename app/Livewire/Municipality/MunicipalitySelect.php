<?php

namespace App\Livewire\Municipality;

use LivewireUI\Modal\ModalComponent;

class MunicipalitySelect extends ModalComponent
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

    public function mount($provinceId)
    {
        $this->provinceId = $provinceId;
    }

    public function render()
    {
        return view('livewire.municipality.municipality-select');
    }
}
