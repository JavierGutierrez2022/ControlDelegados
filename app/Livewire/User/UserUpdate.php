<?php

namespace App\Livewire\User;

use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\Rule;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;
use LivewireUI\Modal\ModalComponent;

class UserUpdate extends ModalComponent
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

    public $user;
    public $roles;
    public $name;
    public $email;
    public $password;
    public $password_confirmation;
    public $role;
    public $state;

    public function mount($userId)
    {
        $this->user = User::find($userId);
        $this->roles = Role::all();
        $this->name = $this->user->name;
        $this->email = $this->user->email;
        $this->role = $this->user->getRoleNames()[0];
        $this->state = $this->user->state;
    }

    public function rules()
    {
        return [
            'name' => [
                'required',
                Rule::unique('users')->ignore($this->user->id)
            ],
            'email' => [
                'required',
                'email',
                Rule::unique('users')->ignore($this->user->id)
            ],
            'state' => [
                'required'
            ],
            'role' => [
                'required'
            ],
        ];
    }

    protected $messages = [
        'name.required' => 'EL CAMPO NOMBRES NO PUEDE ESTAR VACIO',
        'name.unique' => 'EL NOMBRE INGRESADO YA EXISTE',
        'email.required' => 'EL CAMPO EMAIL NO PUEDE ESTAR VACIO',
        'email.email' => 'EL CORREO PROPORCIONADO ES INVÁLIDO',
        'email.unique' => 'EL CORREO PROPORCIONADO YA EXISTE',
        'state.required' => 'DEBE SELECCIONAR EL ESTADO DEL REGISTRO',
        'role.required' => 'DEBE SELECCIONAR UN ROL PARA EL USUARIO'
    ];

    public function save()
    {
        $this->validate();

        $this->user->update([
            'name' => $this->name,
            'email' => $this->email,
            'state' => $this->state
        ]);

        $this->user->syncRoles([$this->role]);

        $this->alert('success', 'Usuario actualizado exitosamente', [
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
        return view('livewire.user.user-update');
    }
}
