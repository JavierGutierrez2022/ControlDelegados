<?php

namespace App\Livewire\User;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use LivewireUI\Modal\ModalComponent;

class UserReset extends ModalComponent
{
    use LivewireAlert;
    public $user;
    public $email;
    public $password;
    public $password_confirmation;


    public function mount($userId)
    {
        $this->user = User::find($userId);
        $this->email = $this->user->email;
    }

    public function rules()
    {
        return [
            'password' => [
                'required',
                'confirmed'
            ],
            'password_confirmation' => [
                'required',
            ],
        ];
    }

    protected $messages = [
        'password.required' => 'EL CAMPO CONTRASEÑA NO PUEDE ESTAR VACIO',
        'password.confirmed' => 'LAS CONTRASEÑAS NO COINCIDEN',
        'password_confirmation.required' => 'EL CAMPO CONFIRMAR CONTRASEÑA NO PUEDE ESTAR VACIO',
    ];

    public function save()
    {
        $this->validate();

        $this->user->update([
            'password' => Hash::make($this->password)
        ]);

        $this->alert('success', 'Contraseña modificada exitosamente', [
            'position' => 'bottom-end',
            'timer' => 3000,
            'toast' => true,
            'timerProgressBar' => true,
        ]);

        $this->closeModal();

        $this->dispatch('pg:eventRefresh-User');
    }

    public function render()
    {
        return view('livewire.user.user-reset');
    }
}
