<?php

namespace App\Livewire\ElectoralPrecinctUser;

use App\Models\User;
use Livewire\Component;
use LivewireUI\Modal\ModalComponent;

class ElectoralPrecinctUserSelect extends ModalComponent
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
    public $user;

    public function mount($userId)
    {
        $this->userId = $userId;
        $this->user = User::find($userId);
    }

    public function render()
    {
        return view('livewire.electoral-precinct-user.electoral-precinct-user-select');
    }
}
