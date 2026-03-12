<?php

namespace App\Livewire\Admin;

use App\Imports\ElectoralPrecinctsImport;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

class PrecinctsImport extends Component
{
    use WithFileUploads;

    public $file;
    public $safeDelete = true; // “No eliminar mesas con acta” por defecto

    protected $rules = [
        'file' => 'required|file|mimes:xlsx,xls,csv',
        'safeDelete' => 'boolean',
    ];

    public function import()
    {
        $this->validate();

        Excel::import(new ElectoralPrecinctsImport((bool)$this->safeDelete), $this->file);

        // Limpia y notifica
        $this->reset('file');
        session()->flash('ok', 'Importación completada.');
        // Opcional: emitir evento para refrescar tablas en otra vista
        $this->dispatch('precincts-updated');
    }

    public function render()
    {
        return view('livewire.admin.precincts-import')->layout('layouts.app');
    }
}
