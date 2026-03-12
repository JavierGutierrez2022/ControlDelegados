<?php

namespace App\Livewire\User;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class UserDashboard extends Component
{
    public function render()
    {
        $user = Auth::user();
        if ($user->hasPermissionTo('user.dashboard')) {
            return view('livewire.user.user-dashboard');
        } else {
            abort(403, 'SIN AUTORIZACIÓN');
        }
    }
}
