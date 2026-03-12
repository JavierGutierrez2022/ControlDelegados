<?php

namespace App\Livewire\ElectoralPrecinct;

use App\Models\ElectoralPrecinct;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridFields;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;


final class ElectoralPrecinctTable extends PowerGridComponent
{
    public string $tableName = 'electoral-precinct-table-brf67y-table';

    public $provinceId;
    public $municipalityId;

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
        $query = ElectoralPrecinct::query()
            ->where('municipality_id', $this->municipalityId);

        // Solo filtra por recintos asignados si NO es sysadmin
        if (!Auth::user()?->hasRole('sysadmin')) {
            $query->whereIn(
                'electoral_precincts.id',
                Auth::user()->electoralPrecincts()->pluck('electoral_precincts.id')
            );
        }

        return $query;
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
            ->add('address')
            ->add('state')
            ->add('slug')
            ->add('created_at');
    }

    public function columns(): array
    {
        return [
            Column::make('Id', 'id'),
            //Column::make('Municipality id', 'municipality_id'),
            Column::make('Name', 'name')
                ->sortable()
                ->searchable(),

            /* Column::make('Address', 'address')
                ->sortable()
                ->searchable(),

            Column::make('State', 'state')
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

    public function actions(ElectoralPrecinct $row): array
    {
        $buttons = array();
        $table_select =
            Button::add('view')
            ->slot('
                    Seleccionar
                ')
            ->id()
            ->class('bg-transparent hover:bg-blue-500 text-blue-700 font-semibold hover:text-white py-2 px-4 border border-blue-500 hover:border-transparent rounded')
            ->openModal('table.table-select', ['provinceId' => $this->provinceId, 'municipalityId' => $this->municipalityId, 'electoralPrecinctId' => $row->id]);
        array_push($buttons, $table_select);
        return $buttons;
    }
}
