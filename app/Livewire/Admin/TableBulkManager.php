<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Municipality;
use App\Models\ElectoralPrecinct;
use App\Models\Table;
use App\Models\ElectoralRecord;
use App\Models\Vote;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TableBulkManager extends Component
{
    // Filtros visibles
    public ?int $municipalityId = null;
    public ?int $electoralPrecinctId = null;

    // Listas para los <select>
    public array $municipalities = [];
    public array $precincts = [];

    // Mesas dibujadas (con estado)
    public array $tables = [];

    public function mount(): void
    {
        // sysadmin ve todo
        $this->municipalities = Municipality::orderBy('name')
            ->get(['id','name'])
            ->map(fn($m) => ['id'=>$m->id,'name'=>$m->name])
            ->all();

        $this->precincts = [];
        $this->tables = [];
    }
    public function search(): void
    {
        // Si hay municipio pero aún no se eligió recinto, recarga la lista de recintos
        if ($this->municipalityId && !$this->electoralPrecinctId) {
            $this->updatedMunicipalityId($this->municipalityId);
            $this->dispatch('toast', type:'info', message:'Recintos cargados para el municipio seleccionado.');
            return;
        }

        // Si ya hay recinto, cargar/recargar las mesas
        if ($this->electoralPrecinctId) {
            $this->loadTables();
            $this->dispatch('toast', type:'success', message:'Mesas actualizadas.');
            return;
        }

        // Si no hay nada seleccionado
        $this->dispatch('toast', type:'warning', message:'Selecciona al menos un municipio.');
    }

    /** Cuando cambia el municipio, limpiamos el recinto y cargamos sus recintos */
    public function updatedMunicipalityId($value): void
    {
        $this->municipalityId = $value ? (int)$value : null;
        $this->electoralPrecinctId = null;
        $this->tables = [];

        if ($this->municipalityId) {
            $this->precincts = ElectoralPrecinct::where('municipality_id', $this->municipalityId)
                ->orderBy('name')
                ->get(['id','name'])
                ->map(fn($p) => ['id'=>$p->id,'name'=>$p->name])
                ->all();
        } else {
            $this->precincts = [];
        }
    }

    /** Cuando el usuario elige un recinto, cargamos sus mesas */
    public function updatedElectoralPrecinctId($value): void
    {
        $this->electoralPrecinctId = $value ? (int)$value : null;
        $this->loadTables();
    }

    public function loadTables(): void
    {
        $this->tables = [];

        if (!$this->electoralPrecinctId) return;

        // Trae mesas ordenadas y estado (rojo si tiene acta, verde si está libre)
        $this->tables = Table::where('electoral_precinct_id', $this->electoralPrecinctId)
            ->orderBy('table_number')
            ->get(['id','table_number'])
            ->map(function ($t) {
                $hasRecord = ElectoralRecord::where('table_id', $t->id)->exists();
                return [
                    'id' => $t->id,
                    'number' => $t->table_number,
                    'loaded' => $hasRecord,   // true = rojo, false = libre
                ];
            })->all();
    }

    /** Confirmación (SweetAlert) */
    public function confirmRelease(): void
    {
        if (!$this->electoralPrecinctId) {
            $this->dispatch('toast', type:'error', message:'Selecciona un recinto.');
            return;
        }
        $this->dispatch('showConfirm');
    }

    /** Libera todas las mesas del recinto (borra actas, votos e imágenes) */
    public function releaseAllInPrecinct(): void
    {
        if (!$this->electoralPrecinctId) return;

        DB::transaction(function () {
            $records = ElectoralRecord::whereHas('table', fn($q) =>
                $q->where('electoral_precinct_id', $this->electoralPrecinctId)
            )->get(['id','image']);

            foreach ($records as $er) {
                if ($er->image) {
                    Storage::disk('public')->delete('uploads/' . ltrim($er->image, '/'));
                }
            }

            $ids = $records->pluck('id')->all();
            Vote::whereIn('electoral_record_id', $ids)->delete();
            ElectoralRecord::whereIn('id', $ids)->delete();
        });

        $this->loadTables();
        $this->dispatch('toast', type:'success', message:'Mesas liberadas correctamente.');
    }

    public function render()
    {
        return view('livewire.admin.table-bulk-manager');
    }
}