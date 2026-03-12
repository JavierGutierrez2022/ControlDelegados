<div class="p-4">
    <h1 class="uppercase text-xl text-center mb-1 pb-5">Registro de nuevo usuario</h1>

    <div class="mt-4">
        <x-label for="name" value="{{ __('NOMBRES') }}" />
        <x-input wire:model='name' class="block mt-1 w-full" type="text" name="name" wire:model='name' />
    </div>

    @error('name')
        <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
            <span class="error">{{ $message }}</span>
        </div>
    @enderror

    <div class="mt-4">
        <x-label for="email" value="{{ __('CORREO ELECTRÓNICO') }}" />
        <x-input wire:model='email' class="block mt-1 w-full" type="email" name="email" wire:model='email' />
    </div>

    @error('email')
        <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
            <span class="error">{{ $message }}</span>
        </div>
    @enderror

    <div class="mt-4">
        <x-label for="name" value="{{ __('CONTRASEÑA') }}" />
        <x-input wire:model='password' class="block mt-1 w-full" type="password" name="password"
            wire:model='password' />
    </div>

    @error('password')
        <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
            <span class="error">{{ $message }}</span>
        </div>
    @enderror

    <div class="mt-4">
        <x-label for="name" value="{{ __('CONFIRMAR CONTRASEÑA') }}" />
        <x-input wire:model='password_confirmation' class="block mt-1 w-full" type="password"
            name="password_confirmation" wire:model='password_confirmation' />
    </div>

    @error('password_confirmation')
        <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
            <span class="error">{{ $message }}</span>
        </div>
    @enderror

    <div class="grid grid-cols-2 gap-4">
        <div class="mt-4">
            <x-label for="name" value="{{ __('ROL DEL USUARIO') }}" />
            @foreach ($roles as $role_item)
                <label>
                    <input type='radio' value='{{ $role_item->name }}' wire:model='role'>
                    {{ $role_item->name }}
                </label><br />
            @endforeach
        </div>

        <div class="mt-4">
            <x-label for="name" value="{{ __('ESTADO') }}" />
            <label>
                <input type='radio' value='ACTIVO' wire:model='state'>
                ACTIVO
            </label><br />
            <label>
                <input type='radio' value='INACTIVO' wire:model='state'>
                INACTIVO
            </label>
        </div>
    </div>

    @error('state')
        <div class="p-1 mb-1 text-xs text-red-800 rounded-lg dark:bg-gray-800 dark:text-red-400" role="alert">
            <span class="error">{{ $message }}</span>
        </div>
    @enderror

    <div class="flex items-center justify-end mt-4">

        <x-button wire:click='save()' class="ms-4 bg-green-600 hover:bg-green-600 focus:bg-green-600">
            {{ __('Guardar') }}
        </x-button>

        <x-button wire:click="$dispatch('closeModal')" class="ms-4 bg-red-600">
            {{ __('Salir') }}
        </x-button>

    </div>
</div>
