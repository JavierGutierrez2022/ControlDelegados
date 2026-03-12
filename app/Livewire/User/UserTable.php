<?php

namespace App\Livewire\User;


use App\Models\User;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\Facades\Rule;
use PowerComponents\LivewirePowerGrid\PowerGridFields;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use App\Models\ElectoralPrecinct;
use App\Models\ElectoralPrecinctUser;


final class UserTable extends PowerGridComponent
{
    public string $tableName = 'User';

    public function setUp(): array
    {
        //$this->showCheckBox();

        return [
            PowerGrid::header(),
            //->showSearchInput(),
            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount(),
        ];
    }

    public function datasource(): Builder
    {
        return User::query()
            ->join('model_has_roles', function ($model_has_roles) {
                $model_has_roles->on('model_has_roles.model_id', '=', 'users.id');
            })
            ->join('roles', function ($roles) {
                $roles->on('model_has_roles.role_id', '=', 'roles.id');
            })
            ->select(['users.*', 'roles.name as role_name', 'users.name as user_name']);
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
            ->add('user_name', fn($row) => $row->user_name)
            ->add('email')
            /* ->add('precincts', function ($dish) {
                return ElectoralPrecinctUser::where('user_id', $dish->id)->count(); */
                // Asignados por usuario, excepto sysadmin que ve el total global
        ->add('precincts', function ($row) {
            static $totalPrecincts = null; // evita repetir el count
            $isSysadmin = strtolower((string)($row->role_name ?? '')) === 'sysadmin';

            if ($isSysadmin) {
                return $totalPrecincts ??= ElectoralPrecinct::count();
            }

            return ElectoralPrecinctUser::where('user_id', $row->id)->count();
                
            })
            ->add('state')
            /* ->add('role', function ($dish) {
                //return $dish->getRoleNames()[0];
                return $dish->role_name; }) */
            ->add('role', fn($row) => $row->role_name)
            ->add('slug')
            ->add('created_at');
    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')
                ->sortable(),

            Column::make('NOMBRE', 'user_name')
                ->sortable()
                ->searchable(),

            Column::make('CORREO', 'email')
                ->sortable()
                ->searchable(),

            Column::make('RECINTOS', 'precincts'),

            Column::make('ESTADO', 'state'),

            Column::make('ROL DE USUARIO', 'role_name'),

            Column::action('')
        ];
    }

    public function filters(): array
    {
        return [
            Filter::inputText('user_name', 'users.name'),
            Filter::inputText('email', 'email'),
            Filter::inputText('role_name', 'roles.name'),
        ];
    }

    public function actions(User $row): array
    {
        $user = Auth::user();
        $buttons = array();
        $user_update =
            Button::add('view')
            ->slot('
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-pencil" viewBox="0 0 16 16">
                        <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325"/>
                    </svg>
                ')
            ->id()
            ->class('bg-transparent hover:bg-blue-500 text-blue-700 font-semibold hover:text-white py-2 px-4 border border-blue-500 hover:border-transparent rounded')
            ->openModal('user.user-update', ['userId' => $row->id]);
        $user_add_precincts =
            Button::add('view')
            ->slot('
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-building-add" viewBox="0 0 16 16">
                        <path d="M12.5 16a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7m.5-5v1h1a.5.5 0 0 1 0 1h-1v1a.5.5 0 0 1-1 0v-1h-1a.5.5 0 0 1 0-1h1v-1a.5.5 0 0 1 1 0"/>
                        <path d="M2 1a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6.5a.5.5 0 0 1-1 0V1H3v14h3v-2.5a.5.5 0 0 1 .5-.5H8v4H3a1 1 0 0 1-1-1z"/>
                        <path d="M4.5 2a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm3 0a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm3 0a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm-6 3a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm3 0a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm3 0a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm-6 3a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm3 0a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5z"/>
                    </svg>
                ')
            ->id()
            ->class('bg-transparent hover:bg-orange-500 text-orange-700 font-semibold hover:text-white py-2 px-4 border border-orange-500 hover:border-transparent rounded')
            ->openModal('electoral-precinct-user.electoral-precinct-user-select', ['userId' => $row->id]);
        $reset_user_password =
            Button::add('view')
            ->slot('
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-key" viewBox="0 0 16 16">
                        <path d="M0 8a4 4 0 0 1 7.465-2H14a.5.5 0 0 1 .354.146l1.5 1.5a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0L13 9.207l-.646.647a.5.5 0 0 1-.708 0L11 9.207l-.646.647a.5.5 0 0 1-.708 0L9 9.207l-.646.647A.5.5 0 0 1 8 10h-.535A4 4 0 0 1 0 8m4-3a3 3 0 1 0 2.712 4.285A.5.5 0 0 1 7.163 9h.63l.853-.854a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .708 0l.646.647.646-.647a.5.5 0 0 1 .708 0l.646.647.793-.793-1-1h-6.63a.5.5 0 0 1-.451-.285A3 3 0 0 0 4 5"/>
                        <path d="M4 8a1 1 0 1 1-2 0 1 1 0 0 1 2 0"/>
                    </svg>
                ')
            ->id()
            ->class('bg-transparent hover:bg-purple-500 text-purple-700 font-semibold hover:text-white py-2 px-4 border border-purple-500 hover:border-transparent rounded')
            ->openModal('user.user-reset', ['userId' => $row->id]);
        if ($user->hasPermissionTo('user.update')) {
            array_push($buttons, $user_update);
        }
        array_push($buttons, $user_add_precincts);
        if ($user->hasPermissionTo('user.reset')) {
            array_push($buttons, $reset_user_password);
        }
        return $buttons;
    }
}
