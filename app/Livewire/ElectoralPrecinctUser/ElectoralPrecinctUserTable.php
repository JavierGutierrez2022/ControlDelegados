<?php

namespace App\Livewire\ElectoralPrecinctUser;

use App\Models\ElectoralPrecinct;
use App\Models\ElectoralPrecinctUser;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridFields;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use Illuminate\Support\Str;

final class ElectoralPrecinctUserTable extends PowerGridComponent
{
    public string $tableName = 'ElectoralPrecinctUser';

    public $userId;

    public function setUp(): array
    {
        $this->showCheckBox();

        return [
            PowerGrid::header()
                ->showSearchInput(),
            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount(),
        ];
    }

    public function datasource(): Builder
    {
        $user = User::find($this->userId);

        $q = ElectoralPrecinct::query()
            ->join('municipalities', function ($municipalities) {
                $municipalities->on('electoral_precincts.municipality_id', '=', 'municipalities.id');
            })
            ->join('provinces', function ($provinces) {
                $provinces->on('municipalities.province_id', '=', 'provinces.id');
            });

        // Si NO es sysadmin -> sólo lo asignado al usuario
        if (!$user->hasRole('sysadmin')) {
            $q->whereIn(
                'electoral_precincts.id',
                $user->electoralPrecincts()->pluck('electoral_precinct_id')->toArray()
            );
        }
        // Si es sysadmin, no se filtra: verá TODOS los recintos.

        return $q->select([
            'electoral_precincts.*',
            'municipalities.name as municipality_name',
            'provinces.name as province_name',
        ]);
    }

    public function header(): array
    {
        return [
            Button::add('bulk-remove-electoral-precincts')
                ->slot('Quitar recintos seleccionados (<span x-text="window.pgBulkActions.count(\'' . $this->tableName . '\')"></span>)')
                ->class('pg-btn-white dark:ring-pg-primary-600 dark:border-pg-primary-600 dark:hover:bg-pg-primary-700 dark:ring-offset-pg-primary-800 dark:text-pg-primary-300 dark:bg-pg-primary-700')
                ->dispatch('bulkRemoveElectoralPrecincts', []),
        ];
    }

    #[On('bulkRemoveElectoralPrecincts')]
    public function bulkRemoveElectoralPrecincts(): void
    {
        //dd(User::find($this->userId)->electoralPrecincts->pluck('id')->toArray());
        $user = User::find($this->userId);

        $precinctIds = $user->electoralPrecincts->pluck('id')->toArray();
        $precinctIds = array_diff($precinctIds, $this->checkboxValues);
        $syncData = [];
        foreach ($precinctIds as $precinctId) {
            $syncData[$precinctId] = [
                'slug' => Str::uuid(),
            ];
        }
        $user->electoralPrecincts()->sync($syncData);

        $this->dispatch('pg:eventRefresh-ElectoralPrecinctUser');
        $this->dispatch('pg:eventRefresh-User');
    }

    public function relationSearch(): array
    {
        return [];
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('province_id')
            ->add('municipality_id')
            ->add('name')
            ->add('electoral_seat')
            ->add('table')
            ->add('enabled')
            ->add('disabled')
            ->add('address')
            ->add('state')
            ->add('slug')
            ->add('created_at');
    }

    public function columns(): array
    {
        return [
            Column::make('Id', 'id'),
            Column::make('Provincia', 'province_name'),
            Column::make('Municipio', 'municipality_name'),
            Column::make('Recinto Electoral', 'name')
                ->sortable()
                ->searchable(),

            Column::make('Mesas', 'table')
                ->sortable()
                ->searchable(),

            Column::action('')
        ];
    }

    public function filters(): array
    {
        return [
            Filter::inputText('province_name', 'provinces.name'),
            Filter::inputText('municipality_name', 'municipalities.name'),
            Filter::inputText('name', 'electoral_precincts.name')
        ];
    }

    #[On('removePrecinctToUser')]
    public function removePrecinctToUser($rowId): void
    {
        ElectoralPrecinctUser::where('electoral_precinct_id', $rowId)->first()->delete();
        //$this->js('alert(' . $this->rowId . ')');
        $this->dispatch('pg:eventRefresh-ElectoralPrecinctUser');
        //$this->dispatch('pg:eventRefresh-User');
    }

    public function actions(ElectoralPrecinct $row): array
    {
        $buttons = array();
        /* $electoral_precinct_add =
            Button::add('view')
            ->slot('
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-trash3" viewBox="0 0 16 16">
                        <path d="M6.5 1h3a.5.5 0 0 1 .5.5v1H6v-1a.5.5 0 0 1 .5-.5M11 2.5v-1A1.5 1.5 0 0 0 9.5 0h-3A1.5 1.5 0 0 0 5 1.5v1H1.5a.5.5 0 0 0 0 1h.538l.853 10.66A2 2 0 0 0 4.885 16h6.23a2 2 0 0 0 1.994-1.84l.853-10.66h.538a.5.5 0 0 0 0-1zm1.958 1-.846 10.58a1 1 0 0 1-.997.92h-6.23a1 1 0 0 1-.997-.92L3.042 3.5zm-7.487 1a.5.5 0 0 1 .528.47l.5 8.5a.5.5 0 0 1-.998.06L5 5.03a.5.5 0 0 1 .47-.53Zm5.058 0a.5.5 0 0 1 .47.53l-.5 8.5a.5.5 0 1 1-.998-.06l.5-8.5a.5.5 0 0 1 .528-.47M8 4.5a.5.5 0 0 1 .5.5v8.5a.5.5 0 0 1-1 0V5a.5.5 0 0 1 .5-.5"/>
                    </svg>
                ')
            ->id()
            ->class('bg-transparent hover:bg-red-500 text-red-700 font-semibold hover:text-white py-2 px-4 border border-red-500 hover:border-transparent rounded')
            ->dispatch('removePrecinctToUser', ['rowId' => $row->id]);

        if ($row->fill == 0) {
            array_push($buttons, $electoral_precinct_add);
        } */

        return $buttons;
    }
}
