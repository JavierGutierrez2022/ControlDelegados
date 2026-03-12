<?php

namespace App\Livewire\ElectoralRecordChecker;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ElectoralRecordCheckerDashboard extends Component
{
    public function render()
    {
        $user = Auth::user();
        if ($user->hasPermissionTo('checker.dashboard')) {
            return view('livewire.electoral-record-checker.electoral-record-checker-dashboard');
        } else {
            abort(403, 'SIN AUTORIZACIÓN');
        }
    }
}
