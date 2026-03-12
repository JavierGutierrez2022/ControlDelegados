<?php

namespace App\Livewire\ElectoralRecordOperator;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ElectoralRecordOperatorDashboard extends Component
{
    public function render()
    {
        $user = Auth::user();
        if ($user->hasPermissionTo('operator.dashboard')) {
            return view('livewire.electoral-record-operator.electoral-record-operator-dashboard');
        } else {
            abort(403, 'SIN AUTORIZACIÓN');
        }
    }
}
