<?php

namespace App\Livewire\ElectoralRecordChecker;

use App\Models\Department;
use App\Models\ElectoralPrecinct;
use App\Models\ElectoralRecord;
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

final class ElectoralRecordCheckerTable extends PowerGridComponent
{
    public string $tableName = 'ElectoralRecordChecker';

    public $provinceId;
    public $municipality;


    public function setUp(): array
    {
        $this->showCheckBox();

        return [
            PowerGrid::header()
                ->withoutLoading(),
            //->showSearchInput(),
            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount(),
        ];
    }

    public function header(): array
    {
        return [
            Button::add('bulk-verify-electoral-record')
                ->slot('Verificar seleccion (<span x-text="window.pgBulkActions.count(\'' . $this->tableName . '\')"></span>)')
                ->class('pg-btn-white dark:ring-pg-primary-600 dark:border-pg-primary-600 dark:hover:bg-pg-primary-700 dark:ring-offset-pg-primary-800 dark:text-pg-primary-300 dark:bg-pg-primary-700')
                ->dispatch('bulkVerifyElectoralRecord', []),
            Button::add('bulk-revert-verify-electoral-record')
                ->slot('Revertir seleccion (<span x-text="window.pgBulkActions.count(\'' . $this->tableName . '\')"></span>)')
                ->class('pg-btn-white dark:ring-pg-primary-600 dark:border-pg-primary-600 dark:hover:bg-pg-primary-700 dark:ring-offset-pg-primary-800 dark:text-pg-primary-300 dark:bg-pg-primary-700')
                ->dispatch('bulkRevertVerifyElectoralRecord', []),
        ];
    }

    #[On('bulkVerifyElectoralRecord')]
    public function bulkVerifyElectoralRecord(): void
    {
        if ($this->checkboxValues) {

            foreach ($this->checkboxValues as $value) {
                $ep = ElectoralRecord::find($value);
                $ep->update([
                    'verified' => 1
                ]);
            }

            $this->dispatch('pg:eventRefresh-ElectoralRecordChecker');
        }
    }

    #[On('bulkRevertVerifyElectoralRecord')]
    public function bulkRevertVerifyElectoralRecord(): void
    {
        if ($this->checkboxValues) {
            foreach ($this->checkboxValues as $value) {
                $ep = ElectoralRecord::find($value);
                $ep->update([
                    'verified' => 0
                ]);
            }

            $this->dispatch('pg:eventRefresh-ElectoralRecordChecker');
        }
    }

    public function datasource(): Builder
    {
        $checkers = [
            53 => range(1, 353),
            54 => range(354, 706),
            55 => range(707, 1059),
            56 => range(1060, 1412),
            57 => range(1413, 1767),
        ];
        //dd($checkers[53]);
        switch (Auth::user()->id) {
            case 53:
                return $this->showTables($checkers[53]);
                break;
            case 54:
                return $this->showTables($checkers[54]);
                break;
            case 55:
                return $this->showTables($checkers[55]);
                break;
            case 56:
                return $this->showTables($checkers[56]);
                break;
            case 57:
                return $this->showTables($checkers[57]);
            default:
                return $this->showTables(range(1, 1767));
                break;
        }
    }

    public function showTables($arrayIn)
    {
        return ElectoralRecord::query()
            ->join('tables', function ($tables) {
                $tables->on('electoral_records.table_id', '=', 'tables.id');
            })
            ->join('electoral_precincts', function ($electoral_precincts) {
                $electoral_precincts->on('tables.electoral_precinct_id', '=', 'electoral_precincts.id');
            })
            ->join('municipalities', function ($municipalities) {
                $municipalities->on('electoral_precincts.municipality_id', '=', 'municipalities.id');
            })
            ->join('provinces', function ($provinces) {
                $provinces->on('municipalities.province_id', '=', 'provinces.id');
            })
            ->join('departments', function ($departments) {
                $departments->on('provinces.department_id', '=', 'departments.id');
            })
            //->whereIn('electoral_precincts.id', Auth::user()->electoralPrecincts->pluck('id')->toArray())
            ->whereIn('tables.id', $arrayIn)
            ->select([
                'electoral_records.*',
                'electoral_records.id as electoral_record_id',
                'departments.name as department_name',
                'provinces.name as province_name',
                'municipalities.name as municipality_name',
                'electoral_precincts.name as electoral_precinct_name',
                'tables.table_number as table_number',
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
            ->add('department_name')
            ->add('table_id')
            ->add('image', function ($dish) {
                if (file_exists('storage/uploads/' . $dish->image . '')) {
                    return '<a href="' . asset("storage/uploads/$dish->image") . '" target="_blank">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" class="fill-sky-600 bi bi-link" viewBox="0 0 16 16">
                            <path d="M6.354 5.5H4a3 3 0 0 0 0 6h3a3 3 0 0 0 2.83-4H9q-.13 0-.25.031A2 2 0 0 1 7 10.5H4a2 2 0 1 1 0-4h1.535c.218-.376.495-.714.82-1z"/>
                            <path d="M9 5.5a3 3 0 0 0-2.83 4h1.098A2 2 0 0 1 9 6.5h3a2 2 0 1 1 0 4h-1.535a4 4 0 0 1-.82 1H12a3 3 0 1 0 0-6z"/>
                        </svg>';
                } else {
                    return '<a href="' . asset("storage/uploads/acta-electoral-test.png") . '" target="_blank">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" class="fill-sky-600 bi bi-link" viewBox="0 0 16 16">
                        <path d="M6.354 5.5H4a3 3 0 0 0 0 6h3a3 3 0 0 0 2.83-4H9q-.13 0-.25.031A2 2 0 0 1 7 10.5H4a2 2 0 1 1 0-4h1.535c.218-.376.495-.714.82-1z"/>
                        <path d="M9 5.5a3 3 0 0 0-2.83 4h1.098A2 2 0 0 1 9 6.5h3a2 2 0 1 1 0 4h-1.535a4 4 0 0 1-.82 1H12a3 3 0 1 0 0-6z"/>
                    </svg>';
                }
            })
            ->add('fill', function ($dish) {
                $false = '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" class="cursor-pointer fill-red-600 bi bi-toggle-off" viewBox="0 0 16 16">
                            <path d="M11 4a4 4 0 0 1 0 8H8a5 5 0 0 0 2-4 5 5 0 0 0-2-4zm-6 8a4 4 0 1 1 0-8 4 4 0 0 1 0 8M0 8a5 5 0 0 0 5 5h6a5 5 0 0 0 0-10H5a5 5 0 0 0-5 5"/>
                        </svg>';

                $true = '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" class=" cursor-pointer fill-green-600 bi bi-toggle-on" viewBox="0 0 16 16">
                            <path d="M5 3a5 5 0 0 0 0 10h6a5 5 0 0 0 0-10zm6 9a4 4 0 1 1 0-8 4 4 0 0 1 0 8"/>
                        </svg>';
                return $dish->fill ? $true : $false;
            })
            ->add('observed', function ($dish) {
                $false = '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" class="cursor-pointer fill-red-600 bi bi-toggle-off" viewBox="0 0 16 16">
                            <path d="M11 4a4 4 0 0 1 0 8H8a5 5 0 0 0 2-4 5 5 0 0 0-2-4zm-6 8a4 4 0 1 1 0-8 4 4 0 0 1 0 8M0 8a5 5 0 0 0 5 5h6a5 5 0 0 0 0-10H5a5 5 0 0 0-5 5"/>
                        </svg>';

                $true = '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" class=" cursor-pointer fill-green-600 bi bi-toggle-on" viewBox="0 0 16 16">
                            <path d="M5 3a5 5 0 0 0 0 10h6a5 5 0 0 0 0-10zm6 9a4 4 0 1 1 0-8 4 4 0 0 1 0 8"/>
                        </svg>';
                return $dish->observed ? $true : $false;
            })
            ->add('verified', function ($dish) {
                $false = '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" class="cursor-pointer fill-red-600 bi bi-toggle-off" viewBox="0 0 16 16">
                            <path d="M11 4a4 4 0 0 1 0 8H8a5 5 0 0 0 2-4 5 5 0 0 0-2-4zm-6 8a4 4 0 1 1 0-8 4 4 0 0 1 0 8M0 8a5 5 0 0 0 5 5h6a5 5 0 0 0 0-10H5a5 5 0 0 0-5 5"/>
                        </svg>';

                $true = '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" class=" cursor-pointer fill-green-600 bi bi-toggle-on" viewBox="0 0 16 16">
                            <path d="M5 3a5 5 0 0 0 0 10h6a5 5 0 0 0 0-10zm6 9a4 4 0 1 1 0-8 4 4 0 0 1 0 8"/>
                        </svg>';
                return $dish->verified ? $true : $false;
            })

            ->add('created_at');
    }

    public function columns(): array
    {
        return [
            Column::make('Id', 'electoral_record_id'),
            //Column::make('TID', 'table_id'),
            //Column::make('Departamento', 'department_name'),
            Column::make('Provincia', 'province_name'),
            Column::make('Municipio', 'municipality_name'),
            Column::make('Recinto', 'electoral_precinct_name'),
            Column::make('Mesa', 'table_number'),
            Column::make('Ver Acta', 'image')
                ->sortable()
                ->searchable(),

            Column::make('Llenado', 'fill')
                ->sortable()
                ->searchable(),

            Column::make('Observado', 'observed')
                ->sortable()
                ->searchable(),

            Column::make('Verificado', 'verified')
                ->sortable()
                ->searchable(),

            Column::action('Verificar')
        ];
    }

    public function filters(): array
    {
        return [

            Filter::inputText('province_name', 'provinces.name'),
            Filter::inputText('municipality_name', 'municipalities.name'),
            Filter::inputText('electoral_precinct_name', 'electoral_precincts.name'),
            Filter::inputText('table_number', 'tables.table_number'),
            Filter::boolean('fill')
                ->label('SI', 'NO'),
            Filter::boolean('observed')
                ->label('SI', 'NO'),
            Filter::boolean('verified')
                ->label('SI', 'NO'),
        ];
    }

    public function actions(ElectoralRecord $row): array
    {
        $buttons = array();
        $electoral_record_checker_check =
            Button::add('view')
            ->slot('
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-pencil" viewBox="0 0 16 16">
                        <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325"/>
                    </svg>
                ')
            ->id()
            ->class('bg-transparent hover:bg-blue-500 text-blue-700 font-semibold hover:text-white py-2 px-4 border border-blue-500 hover:border-transparent rounded')
            ->openModal('electoral-record-checker.electoral-record-checker-check', ['electoralRecordId' => $row->id]);

        if ($row->fill) {
            array_push($buttons, $electoral_record_checker_check);
        }

        return $buttons;
    }
}
