<?php

namespace App\Livewire\Municipality;

use App\Models\Municipality;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridFields;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;

final class MunicipalityTable extends PowerGridComponent
{
    public string $tableName = 'municipality-table-zpnrmd-table';

    public $provinceId;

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
            // Sysadmin ve todos los municipios de la provincia elegida
            if (auth()->user()?->hasRole('sysadmin')) {
                return \App\Models\Municipality::query()
                    ->where('province_id', $this->provinceId);
            }

            // Para otros roles: solo municipios donde tenga recintos
            $precincts = auth()->user()->electoralPrecincts;
            $municipalities = \App\Models\Municipality::whereIn('id', $precincts->pluck('municipality_id'))->get();

            return \App\Models\Municipality::query()
                ->where('province_id', $this->provinceId)
                ->whereIn('municipalities.id', $municipalities->pluck('id')->toArray());
        }

    public function relationSearch(): array
    {
        return [];
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('name')
            ->add('district')
            ->add('state')
            ->add('slug')
            ->add('created_at');
    }

    public function columns(): array
    {
        return [
            Column::make('Id', 'id'),
            Column::make('Name', 'name')
                ->sortable()
                ->searchable(),

            /* Column::make('District', 'district')
                ->sortable()
                ->searchable(), */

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

    public function actions(Municipality $row): array
    {
        $buttons = array();
        $electoral_precinct_select =
            Button::add('view')
            ->slot('
                    Seleccionar
                ')
            ->id()
            ->class('bg-transparent hover:bg-blue-500 text-blue-700 font-semibold hover:text-white py-2 px-4 border border-blue-500 hover:border-transparent rounded')
            ->openModal('electoral-precinct.electoral-precinct-select', ['provinceId' => $this->provinceId, 'municipalityId' => $row->id]);
        array_push($buttons, $electoral_precinct_select);
        return $buttons;
    }
}
