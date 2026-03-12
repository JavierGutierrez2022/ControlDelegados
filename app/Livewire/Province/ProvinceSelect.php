<?php

namespace App\Livewire\Province;

use LivewireUI\Modal\ModalComponent;

class ProvinceSelect extends ModalComponent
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

    public function render()
    {
        return view('livewire.province.province-select');
    }
}
