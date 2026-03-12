<?php

namespace App\Livewire\Result;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ResultDashboard extends Component
{
    public function render()
    {
        $user = Auth::user();
        if ($user->hasPermissionTo('viewer.dashboard')) {
            return view('livewire.result.result-dashboard');
        } else {
            abort(403, 'SIN AUTORIZACIÓN');
        }
    }
}
