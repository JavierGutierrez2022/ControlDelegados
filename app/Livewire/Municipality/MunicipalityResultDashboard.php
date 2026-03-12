<?php

namespace App\Livewire\Municipality;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class MunicipalityResultDashboard extends Component
{
    public function render()
    {
        $user = Auth::user();
        if ($user->hasPermissionTo('viewer.dashboard')) {
            return view('livewire.municipality.municipality-result-dashboard');
        } else {
            abort(403, 'SIN AUTORIZACIÓN');
        }
    }
}
