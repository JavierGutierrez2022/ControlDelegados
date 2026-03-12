<?php

namespace App\Livewire\ElectoralPrecinctUser;

use App\Models\ElectoralPrecinct;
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

final class ElectoralPrecinctUserAddTable extends PowerGridComponent
{
    public string $tableName = 'electoral-precinct-user-add-table-qzcmva-table';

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

    public function header(): array
    {
        return [
            Button::add('bulk-add-electoral-precincts')
                ->slot('Asignar recintos seleccionados (<span x-text="window.pgBulkActions.count(\'' . $this->tableName . '\')"></span>)')
                ->class('pg-btn-white dark:ring-pg-primary-600 dark:border-pg-primary-600 dark:hover:bg-pg-primary-700 dark:ring-offset-pg-primary-800 dark:text-pg-primary-300 dark:bg-pg-primary-700')
                ->dispatch('bulkAddElectoralPrecincts', []),
        ];
    }

    #[On('bulkAddElectoralPrecincts')]
    public function bulkAddElectoralPrecincts(): void
    {
        //dd(User::find($this->userId)->electoralPrecincts->pluck('id')->toArray());
        $user = User::find($this->userId);
        foreach ($user->electoralPrecincts->pluck('id')->toArray() as $ep) {
            $this->checkboxValues[] = $ep;
        }

        //$precinctIds = [1, 2, 3];

        $syncData = [];
        foreach ($this->checkboxValues as $precinctId) {
            $syncData[$precinctId] = [
                'slug' => Str::uuid(),
            ];
        }
        $user->electoralPrecincts()->sync($syncData);

        $this->dispatch('pg:eventRefresh-User');
        $this->dispatch('pg:eventRefresh-ElectoralPrecinctUser');
        $this->dispatch('closeModal');

        //$this->checkboxValues[] = Auth::user()->electoralPrecincts->pluck('id')->toArray();
        //dd($this->checkboxValues);
        /* Staff::whereIn('id', $this->checkboxValues)->update(['state' => 'INACTIVO']);
        $this->dispatch('pg:eventRefresh-Staff'); */
        /* dd([
            'dishIds'                 => $this->checkboxValues,
            'confirmationTitle'       => 'Delete dish',
            'confirmationDescription' => 'Are you sure you want to delete this dish?',
        ]); */
    }

    public function datasource(): Builder
    {
        return ElectoralPrecinct::query()
            ->join('municipalities', function ($municipalities) {
                $municipalities->on('electoral_precincts.municipality_id', '=', 'municipalities.id');
            })
            ->join('provinces', function ($provinces) {
                $provinces->on('municipalities.province_id', '=', 'provinces.id');
            })
            ->join('departments', function ($departments) {
                $departments->on('provinces.department_id', '=', 'departments.id');
            })
            ->whereNotIn('electoral_precincts.id', User::find($this->userId)->electoralPrecincts->pluck('id')->toArray())
            ->select([
                'electoral_precincts.*',
                'municipalities.name as municipality_name',
                'provinces.name as province_name',
                'departments.name as department_name',
            ]);
    }

    public function relationSearch(): array
    {
        return [];
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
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
            Column::make('Departamento', 'department_name'),
            Column::make('Municipio', 'municipality_name'),
            Column::make('Recinto Electoral', 'name')
                ->searchable(),
            Column::make('Cantidad de mesas', 'table'),
            Column::action('')
        ];
    }

    public function filters(): array
    {
        return [
            Filter::inputText('municipality_name', 'municipalities.name'),
            Filter::inputText('name', 'electoral_precincts.name'),
        ];
    }

    #[\Livewire\Attributes\On('edit')]
    public function edit($rowId): void
    {
        $this->js('alert(' . $rowId . ')');
    }

    public function actions(ElectoralPrecinct $row): array
    {
        return [
            /* Button::add('edit')
                ->slot('Edit: ' . $row->id)
                ->id()
                ->class('pg-btn-white dark:ring-pg-primary-600 dark:border-pg-primary-600 dark:hover:bg-pg-primary-700 dark:ring-offset-pg-primary-800 dark:text-pg-primary-300 dark:bg-pg-primary-700')
                ->dispatch('edit', ['rowId' => $row->id]) */];
    }

    /*
    public function actionRules($row): array
    {
       return [
            // Hide button edit for ID 1
            Rule::button('edit')
                ->when(fn($row) => $row->id === 1)
                ->hide(),
        ];
    }
    */
}
