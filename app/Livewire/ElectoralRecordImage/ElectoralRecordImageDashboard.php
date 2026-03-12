<?php

namespace App\Livewire\ElectoralRecordImage;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ElectoralRecordImageDashboard extends Component
{
    public function render()
    {
        $user = Auth::user();
        if ($user->hasPermissionTo('charger.dashboard')) {
            return view('livewire.electoral-record.electoral-record-image-dashboard');
        } else {
            abort(403, 'SIN AUTORIZACIÓN');
        }
    }
}
