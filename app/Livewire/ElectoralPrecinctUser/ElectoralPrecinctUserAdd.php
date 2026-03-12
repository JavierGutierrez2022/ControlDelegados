<?php

namespace App\Livewire\ElectoralPrecinctUser;

use Livewire\Component;
use LivewireUI\Modal\ModalComponent;

class ElectoralPrecinctUserAdd extends ModalComponent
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

    public $userId;

    public function mount($userId)
    {
        $this->userId = $userId;
    }

    public function render()
    {
        return view('livewire.electoral-precinct-user.electoral-precinct-user-add');
    }
}
