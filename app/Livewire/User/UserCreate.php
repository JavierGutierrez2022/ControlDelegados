<?php

namespace App\Livewire\User;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use LivewireUI\Modal\ModalComponent;
use Illuminate\Support\Str;
use Jantinnerezo\LivewireAlert\LivewireAlert;

class UserCreate extends ModalComponent
{
    use LivewireAlert;

    public static function modalMaxWidth(): string
    {
        return 'sm';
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

    public $roles;
    public $name;
    public $email;
    public $password;
    public $password_confirmation;
    public $role;
    public $state;

    public function mount()
    {
        $this->roles = Role::all();
        $this->role = 'charger';
        $this->state = 'ACTIVO';
    }

    protected $rules = [
        'name' => 'required',
        'email' => 'required|email',
        'password' => 'required|confirmed',
        'password_confirmation' => 'required',
        'role' => 'required',
        'state' => 'required',
    ];

    protected $messages = [
        'name.required' => 'EL CAMPO NOMBRES NO PUEDE ESTAR VACIO',
        'email.required' => 'EL CAMPO EMAIL NO PUEDE ESTAR VACIO',
        'email.email' => 'EL CORREO PROPORCIONADO ES INVÁLIDO',
        'password.required' => 'EL CAMPO CONTRASEÑA NO PUEDE ESTAR VACIO',
        'password.confirmed' => 'LAS CONTRASEÑAS NO COINCIDEN',
        'password_confirmation.required' => 'EL CAMPO CONFIRMAR CONTRASEÑA NO PUEDE ESTAR VACIO',
        'state.required' => 'DEBE SELECCIONAR EL ESTADO DEL REGISTRO',
        'role.required' => 'EL CAMPO CONTRASEÑA NO PUEDE ESTAR VACIO'
    ];

    public function save()
    {
        $this->validate();

        $newUser = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'state' => $this->state,
            'slug' => Str::uuid()
        ]);

        $newUser->syncRoles([$this->role]);

        $this->alert('success', 'Usuario registrado exitosamente', [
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
        return view('livewire.user.user-create');
    }
}
