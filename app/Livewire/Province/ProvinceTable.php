<?php

namespace App\Livewire\Province;

use App\Models\Department;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridFields;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;

final class ProvinceTable extends PowerGridComponent
{
    public string $tableName = 'province-table-rs2ubj-table';

    public function setUp(): array
    {
        //$this->showCheckBox();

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
        // Si es sysadmin, no filtrar
        if (auth()->user()?->hasRole('sysadmin')) {
            return \App\Models\Province::query();
        }

        // Para otros roles: filtrar por lo asignado
        $precincts = auth()->user()->electoralPrecincts;
        $municipalities = \App\Models\Municipality::whereIn('id', $precincts->pluck('municipality_id'))->get();
        $provinces = \App\Models\Province::whereIn('id', $municipalities->pluck('province_id'));
        return \App\Models\Province::query()
            ->whereIn('provinces.id', $provinces->pluck('id')->toArray());
    }

    public function relationSearch(): array
    {
        return [];
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('department_id', function ($dish) {
                return Department::find($dish->department_id)->name;
            })
            ->add('name')
            ->add('state')
            ->add('slug')
            ->add('created_at');
    }

    public function columns(): array
    {
        return [
            Column::make('Id', 'id'),
            //Column::make('departamento', 'department_id'),
            Column::make('Provincia', 'name')
                ->searchable(),

            /* Column::make('State', 'state')
                ->sortable()
                ->searchable(),

            Column::make('Slug', 'slug')
                ->sortable()
                ->searchable(),

            Column::make('Created at', 'created_at_formatted', 'created_at')
                ->sortable(),

            Column::make('Created at', 'created_at')
                ->sortable()
                ->searchable(), */

            Column::action('')
        ];
    }

    public function filters(): array
    {
        return [];
    }

    public function actions(Province $row): array
    {
        $buttons = array();
        $municipality_select =
            Button::add('view')
            ->slot('
                    Seleccionar
                ')
            ->id()
            ->class('bg-transparent hover:bg-blue-500 text-blue-700 font-semibold hover:text-white py-2 px-4 border border-blue-500 hover:border-transparent rounded')
            ->openModal('municipality.municipality-select', ['provinceId' => $row->id]);
        array_push($buttons, $municipality_select);
        return $buttons;
    }
}
