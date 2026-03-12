<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;

use App\Exports\PrecinctsExport;
use Maatwebsite\Excel\Facades\Excel;

use App\Models\Department;
use App\Models\Province;
use App\Models\Municipality;
use App\Models\ElectoralPrecinct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Table;
use App\Models\ElectoralRecord;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On; // si usas LW v3 no es necesario
use PhpOffice\PhpSpreadsheet\IOFactory;



class ElectoralPrecinctsPage extends Component
{
    use WithPagination, WithFileUploads;

    public $departmentId = '';
    public $provinceId   = '';
    public $municipalityId = '';
    public $precinctId = '';
    public $search = '';
    public $perPage = 10;

    public $departments = [];
    public $provinces   = [];
    public $municipalities = [];

    public $precinctOptions; // colecciÃƒÂ³n

    // Form recinto
    public $showForm = false;
    public $editingId = null;

    public $form = [
        'municipality_id' => '',
        'name'            => '',
        'address'         => '',
        'electoral_seat'  => '',
        'enabled'         => 1,
        'disabled'        => 0,
        'state'           => 'ACTIVO',
        'table'           => 0,       // <- nÃƒÂºmero de mesas
    ];

    // Mesas
    public $showTables = false;
    public $currentPrecinctId = null;
    public $tables = [];
    public $tableCodes = [];
    public $newTableNumber = '';
    public $codesFile;
    public $codesSheet = 0;
    // Import masivo desde listado
    public $bulkFile;
    public $bulkSheet = 0;
    public $bulkRows = [];
    public $showBulkModal = false;
    // Import de votos
    public $votesFile;
    public $votesSheet = 0;
    public $votesPreview = [];
    public $showVotesModal = false;

    protected $rules = [
        'form.municipality_id' => 'required|exists:municipalities,id',
        'form.name'            => 'required|string|max:255',
        'form.address'         => 'nullable|string|max:255',
        'form.electoral_seat'  => 'nullable|string|max:255',
        'form.enabled'         => 'required|integer|min:0',   // <= nÃƒÂºmeros
        'form.disabled'        => 'required|integer|min:0',   // <= nÃƒÂºmeros
        'form.state'           => 'in:ACTIVO,INACTIVO',
        'form.table'           => 'nullable|integer|min:0',
    ];

    public function mount()
    {
        // si quieres predefinir Tarija:
        // $this->departmentId = Department::where('name', 'Tarija')->value('id');

        $this->departments = Department::orderBy('name')->get(['id','name']);
        $this->loadProvinces();
        $this->loadMunicipalities();

        $this->precinctOptions = collect();
        if ($this->municipalityId) {
            $this->loadPrecinctOptions();
        }
    }

    /** BotÃƒÂ³n BUSCAR: aplica filtros y recarga combos dependientes */
    public function applyFilters()
    {
        // si cambiÃƒÂ³ provincia y el municipio actual no pertenece, lo limpiamos
        if ($this->provinceId) {
            $validMunicipality = Municipality::where('province_id', $this->provinceId)
                ->where('id', $this->municipalityId)->exists();
            if (!$validMunicipality) {
                $this->municipalityId = '';
                $this->precinctId = '';
            }
        }

        // (Re)carga combos dependientes
        $this->loadMunicipalities();
        $this->loadPrecinctOptions();

        $this->resetPage();
        // opcional: flash
        // session()->flash('ok','Filtros actualizados.');
    }

    public function loadProvinces()
    {
        if ($this->departmentId) {
            $this->provinces = Province::where('department_id', $this->departmentId)
                ->orderBy('name')->get(['id','name']);
        } else {
            $this->provinces = Province::orderBy('name')->get(['id','name']);
        }
    }

    public function loadMunicipalities()
    {
        if ($this->provinceId) {
            $this->municipalities = Municipality::where('province_id', $this->provinceId)
                ->orderBy('name')->get(['id','name']);
        } else {
            $this->municipalities = Municipality::orderBy('name')->get(['id','name']);
        }
    }

    private function loadPrecinctOptions(): void
    {
        $this->precinctOptions = $this->municipalityId
            ? ElectoralPrecinct::where('municipality_id', $this->municipalityId)
                ->orderBy('name')->get(['id','name'])
            : collect();
    }

    /** Listado principal */
    public function getPrecinctsProperty()
    {
        $q = ElectoralPrecinct::query()
            ->with(['municipality.province.department'])
            ->when($this->municipalityId, fn($s)=>$s->where('municipality_id',$this->municipalityId))
            ->when($this->provinceId, function($s){
                $s->whereHas('municipality.province', fn($q)=>$q->where('id',$this->provinceId));
            })
            ->when($this->departmentId, function($s){
                $s->whereHas('municipality.province.department', fn($q)=>$q->where('id',$this->departmentId));
            })
            ->when($this->precinctId, fn($s)=>$s->where('id', $this->precinctId)) // Filtro por recinto (opcional)
            ->when($this->search, fn($s)=>$s->where('name','like',"%{$this->search}%"))
            ->orderBy('name');

        return $q->paginate($this->perPage);
    }

    /** CRUD recinto */
    public function openCreate()
    {
        $this->editingId = null;
        $this->form = [
            'municipality_id' => $this->municipalityId ?: '',
            'name'            => '',
            'address'         => '',
            'electoral_seat'  => '',
            'enabled'         => 0,     // <= cantidad
            'disabled'        => 0,     // <= cantidad
            'state'           => 'ACTIVO',
            'table'           => 0,
        ];
       
    $this->showForm = true;   // Ã¢Å“â€¦ El JS del Blade abre el modal Bootstrap
       
    }

    public function openEdit($id)
    {
        $p = ElectoralPrecinct::findOrFail($id);
        $this->editingId = $p->id;
        $this->form = [
            'municipality_id' => $p->municipality_id,
            'name'            => $p->name,
            'address'         => $p->address,
            'electoral_seat'  => $p->electoral_seat,
            'enabled'         => (int) $p->enabled,
            'disabled'        => (int) $p->disabled,
            'state'           => $p->state,
            'table'           => (int) ($p->table ?? 0),
        ];
        
        $this->showForm = true;   // Ã¢Å“â€¦
    }

    public function save()
        {
            $data = $this->validate()['form'];
            $data['enabled']  = max(0, (int)($data['enabled'] ?? 0));
            $data['disabled'] = max(0, (int)($data['disabled'] ?? 0));
            $data['table']    = max(0, (int) ($data['table']    ?? 0));

            if ($this->editingId) {
                ElectoralPrecinct::where('id',$this->editingId)->update($data);
            } else {
                // si no confÃƒÂ­as en el hook del modelo:
                 $data['slug'] = $data['slug'] ?? (string) Str::uuid();
                ElectoralPrecinct::create($data);
            }

            $this->showForm = false;  // Ã¢Å“â€¦ el JS cierra el modal
            $this->editingId = null;
            $this->resetPage();
            session()->flash('ok','Recinto guardado.');
        }

    public function delete($id)
    {
        ElectoralPrecinct::where('id',$id)->delete();
        $this->resetPage();
        session()->flash('ok','Recinto eliminado.');
    }

    /* public function toggleEnabled($id)
    {
        $p = ElectoralPrecinct::findOrFail($id);
        $p->enabled  = $p->enabled ? 0 : 1;
        $p->disabled = $p->enabled ? 0 : 1;
        $p->save();
    } */

    /** Mesas */
    public function openTables($precinctId)
    {
        $this->currentPrecinctId = $precinctId;
        $this->newTableNumber = '';
        $this->reloadTables();
        $this->showTables = true; 
        
    }

    public function reloadTables()
    {
        $this->tables = Table::where('electoral_precinct_id',$this->currentPrecinctId)
            ->orderBy('table_number')->get();

        $this->tableCodes = $this->tables
            ->mapWithKeys(fn($table) => [$table->id => $table->code ?? ''])
            ->toArray();
    }

    public function addTable()
        {
            if (!$this->currentPrecinctId) {
                $this->addError('newTableNumber', 'Seleccione un recinto antes de agregar mesas.');
                return;
            }

            // Validar: nÃƒÂºmero de mesa ÃƒÂºnico dentro del recinto
            $this->validate([
                'newTableNumber' => [
                    'required', 'string', 'max:50',
                    Rule::unique('tables', 'table_number')
                        ->where('electoral_precinct_id', $this->currentPrecinctId),
                ],
            ], [], ['newTableNumber' => 'nÃƒÂºmero de mesa']);

            DB::transaction(function () {
                // slug ÃƒÂºnico dentro del recinto
                $base = Str::slug('mesa-'.$this->newTableNumber);
                $slug = $base;
                $i = 1;
                while (
                    Table::where('electoral_precinct_id', $this->currentPrecinctId)
                        ->where('slug', $slug)->exists()
                ) {
                    $slug = "{$base}-{$i}";
                    $i++;
                }

                Table::create([
                    'electoral_precinct_id' => $this->currentPrecinctId,
                    'table_number'          => $this->newTableNumber,
                    'code'                  => null,
                    'state'                 => 'ACTIVO',
                    'slug'                  => $slug,
                ]);

                // Ã°Å¸â€Â Sincroniza el contador en electoral_precincts.table
                $this->syncPrecinctTableCount($this->currentPrecinctId);
            });

            $this->newTableNumber = '';
            $this->reloadTables();
            session()->flash('ok', 'Mesa creada.');
        }


    public function deleteTable($tableId)
        {
            DB::transaction(function () use ($tableId) {
                $table = Table::findOrFail($tableId);
                $precinctId = (int) $table->electoral_precinct_id;

                $table->delete();

                // Ã°Å¸â€Â Sincroniza el contador en electoral_precincts.table
                $this->syncPrecinctTableCount($precinctId);

                // MantÃƒÂ©n coherente el estado del modal si hiciera falta
                $this->currentPrecinctId = $precinctId;
            });

            $this->reloadTables();
            session()->flash('ok', 'Mesa eliminada.');
        }

        public function closeTables()
    {
        $this->dispatchBrowserEvent('close-modal', ['id' => 'modalTables']);
    }

    /** Recalcula y actualiza la columna `table` del recinto */
        private function syncPrecinctTableCount(int $precinctId): void
        {
            $count = Table::where('electoral_precinct_id', $precinctId)->count();

            // Ojo: la columna se llama literalmente `table`
            ElectoralPrecinct::whereKey($precinctId)->update(['table' => $count]);
        }

        public function saveTableCodes()
        {
            if (!$this->currentPrecinctId) {
                session()->flash('error', 'Selecciona un recinto antes de guardar.');
                return;
            }

            $this->validate([
                'tableCodes.*' => 'nullable|string|max:100',
            ], [], ['tableCodes.*' => 'codigo']);

            $tables = Table::where('electoral_precinct_id', $this->currentPrecinctId)
                ->pluck('id');

            foreach ($this->tableCodes as $tableId => $value) {
                if (!$tables->contains($tableId)) {
                    continue;
                }
                $code = trim($value ?? '');
                Table::where('id', $tableId)->update(['code' => $code !== '' ? $code : null]);
            }

            $this->reloadTables();
            session()->flash('ok', 'Codigos de mesa actualizados.');
            $this->dispatch('table-code-saved');
        }

        public function importCodesFromExcel()
        {
            if (!$this->currentPrecinctId) {
                session()->flash('error', 'Selecciona un recinto y abre el modal antes de importar.');
                return;
            }

            $this->validate([
                'codesFile' => 'required|file|mimes:xlsx,xls,csv',
                'codesSheet' => 'nullable|integer|min:0',
            ], [], [
                'codesFile' => 'archivo',
                'codesSheet' => 'indice de hoja',
            ]);

            $path = $this->codesFile->getRealPath();
            if (!$path || !is_file($path)) {
                Storage::disk('local')->makeDirectory('tmp');
                $stored = $this->codesFile->store('tmp', 'local');
                $path = storage_path('app/' . $stored);
            }

            if (!$path || !is_file($path)) {
                session()->flash('error', 'No se pudo acceder al archivo. Intenta subirlo de nuevo.');
                return;
            }

            $spreadsheet = IOFactory::load($path);
            $sheetIndex = max(0, min($spreadsheet->getSheetCount() - 1, (int) $this->codesSheet));
            $sheet = $spreadsheet->getSheet($sheetIndex);

            $highestRow = $sheet->getHighestRow();
            $highestCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());

            $headers = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $headers[$c] = Str::of($sheet->getCellByColumnAndRow($c, 1)->getValue())->lower()->trim()->toString();
            }

            $findCol = function (array $names) use ($headers) {
                foreach ($names as $name) {
                    $needle = Str::of($name)->lower()->trim()->toString();
                    foreach ($headers as $idx => $header) {
                        if ($header === $needle) {
                            return $idx;
                        }
                    }
                }
                return null;
            };

            $colTable = $findCol(['mesa', 'table', 'table_number', 'numero', 'nro']);
            $colCode = $findCol(['codigo', 'code', 'codigo_mesa']);

            if (!$colTable || !$colCode) {
                session()->flash('error', 'El archivo debe contener columnas de mesa y codigo.');
                return;
            }

            $tables = Table::where('electoral_precinct_id', $this->currentPrecinctId)
                ->get()
                ->mapWithKeys(function ($table) {
                    return [$this->normalizeTableNumber($table->table_number) => $table->id];
                });

            $matched = 0;
            for ($row = 2; $row <= $highestRow; $row++) {
                $tableNumber = $this->cleanExcelString($sheet->getCellByColumnAndRow($colTable, $row)->getValue());
                $codeValue = $this->cleanExcelString($sheet->getCellByColumnAndRow($colCode, $row)->getValue());

                if ($tableNumber === '' || $codeValue === '') {
                    continue;
                }

                $key = $this->normalizeTableNumber($tableNumber);
                if ($tables->has($key)) {
                    $tableId = $tables[$key];
                    $this->tableCodes[$tableId] = $codeValue;
                    $matched++;
                }
            }

            $this->reset('codesFile');

            if ($matched === 0) {
                session()->flash('error', 'No se encontraron mesas que coincidan con el archivo.');
                return;
            }

            session()->flash('ok', "Codigos cargados desde Excel. Coincidencias: {$matched}.");
        }

        private function filteredQuery()
        {
            return ElectoralPrecinct::query()
                ->with(['municipality.province.department'])
                // si quieres que tambiÃƒÂ©n calcule dinÃƒÂ¡micamente mesas:
                ->withCount('tables') // genera tables_count
                ->when($this->provinceId, function ($q) {
                    $q->whereHas('municipality.province', fn($s) =>
                        $s->where('id', $this->provinceId));
                })
                ->when($this->municipalityId, function ($q) {
                    $q->where('municipality_id', $this->municipalityId);
                })
                ->when($this->precinctId, function ($q) {
                    $q->where('id', $this->precinctId);
                });
        }

        public function exportExcel()
        {
            $rows = $this->filteredQuery()
                ->orderBy('name')   // o como prefieras
                ->get();            // TODAS las filas filtradas (sin paginar)

            return Excel::download(new PrecinctsExport($rows), 'recintos_filtrados.xlsx');
        }

        public function render()
        {
            return view('livewire.admin.electoral-precincts-page', [
                'precincts' => $this->precincts,
            ])->layout('layouts.app');
        }

        private function cleanExcelString($value): string
        {
            $value = trim((string) $value);
            if ($value === '') {
                return '';
            }
            $encoding = mb_detect_encoding($value, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true) ?: 'UTF-8';
            $value = mb_convert_encoding($value, 'UTF-8', $encoding);
            $value = preg_replace('/[[:cntrl:]]/', '', $value) ?? '';
            return $value;
        }

        private function normalizeTableNumber($value): string
        {
            return Str::of($value)->trim()->lower()->toString();
        }

        /**
         * Importar cÃƒÂ³digos de mesas para TODOS los recintos filtrados.
         * Columnas requeridas en el Excel: recinto, mesa, codigo
         */
        public function parseBulkCodes()
        {
            $this->validate([
                'bulkFile' => 'required|file|mimes:xlsx,xls,csv',
                'bulkSheet' => 'nullable|integer|min:0',
            ], [], [
                'bulkFile' => 'archivo',
                'bulkSheet' => 'indice de hoja',
            ]);

            $path = $this->bulkFile->getRealPath();
            if (!$path || !is_file($path)) {
                Storage::disk('local')->makeDirectory('tmp');
                $stored = $this->bulkFile->store('tmp', 'local');
                $path = storage_path('app/' . $stored);
            }

            if (!$path || !is_file($path)) {
                session()->flash('error', 'No se pudo acceder al archivo. Intenta subirlo de nuevo.');
                return;
            }

            $spreadsheet = IOFactory::load($path);
            $sheetIndex = max(0, min($spreadsheet->getSheetCount() - 1, (int) $this->bulkSheet));
            $sheet = $spreadsheet->getSheet($sheetIndex);

            $highestRow = $sheet->getHighestRow();
            $highestCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());

            $headers = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $headers[$c] = Str::of($sheet->getCellByColumnAndRow($c, 1)->getValue())->lower()->trim()->toString();
            }

            $findCol = function (array $names) use ($headers) {
                foreach ($names as $name) {
                    $needle = Str::of($name)->lower()->trim()->toString();
                    foreach ($headers as $idx => $header) {
                        if ($header === $needle) {
                            return $idx;
                        }
                    }
                }
                return null;
            };

            $colPrecinct = $findCol(['recinto', 'precinct', 'nombre_recinto']);
            $colTable = $findCol(['mesa', 'table', 'table_number', 'numero', 'nro']);
            $colCode = $findCol(['codigo', 'code', 'codigo_mesa']);

            if (!$colPrecinct || !$colTable || !$colCode) {
                session()->flash('error', 'El archivo debe tener columnas de recinto, mesa y codigo.');
                return;
            }

            // Recintos filtrados actualmente
            $filteredPrecincts = $this->filteredQuery()->get();
            $precinctMap = $filteredPrecincts->mapWithKeys(function ($p) {
                return [$this->normalizeTableNumber($p->name) => $p->id];
            });

            // Mesas de esos recintos
            $tables = Table::whereIn('electoral_precinct_id', $filteredPrecincts->pluck('id'))
                ->get()
                ->groupBy('electoral_precinct_id')
                ->map(function ($group) {
                    return $group->mapWithKeys(function ($t) {
                        return [$this->normalizeTableNumber($t->table_number) => $t];
                    });
                });

            $rows = [];
            for ($row = 2; $row <= $highestRow; $row++) {
                $precinctName = $this->cleanExcelString($sheet->getCellByColumnAndRow($colPrecinct, $row)->getValue());
                $tableNumber = $this->cleanExcelString($sheet->getCellByColumnAndRow($colTable, $row)->getValue());
                $newCode = $this->cleanExcelString($sheet->getCellByColumnAndRow($colCode, $row)->getValue());

                if ($precinctName === '' || $tableNumber === '' || $newCode === '') {
                    continue;
                }

                $pKey = $this->normalizeTableNumber($precinctName);
                $tKey = $this->normalizeTableNumber($tableNumber);

                $precinctId = $precinctMap[$pKey] ?? null;
                $table = $precinctId && isset($tables[$precinctId]) ? ($tables[$precinctId][$tKey] ?? null) : null;

                $rows[] = [
                    'precinct_name' => $precinctName,
                    'table_number'  => $tableNumber,
                    'current_code'  => $table ? ($table->code ?? '') : '',
                    'new_code'      => $newCode,
                    'table_id'      => $table?->id,
                    'found'         => (bool) $table,
                ];
            }

            if (empty($rows)) {
                session()->flash('error', 'No se encontraron filas vÃƒÂ¡lidas en el archivo.');
                return;
            }

            $this->bulkRows = $rows;
            $this->showBulkModal = true;
            session()->flash('ok', 'Archivo cargado. Revisa y aplica para guardar.');
        }

        public function applyBulkCodes()
        {
            if (empty($this->bulkRows)) {
                session()->flash('error', 'No hay datos para aplicar. Carga un Excel primero.');
                return;
            }

            $updated = 0;
            $skipped = 0;

            foreach ($this->bulkRows as $row) {
                if (empty($row['found']) || empty($row['table_id'])) {
                    $skipped++;
                    continue;
                }
                $code = trim($row['new_code'] ?? '');
                $affected = Table::where('id', $row['table_id'])->update(['code' => $code !== '' ? $code : null]);
                $affected ? $updated++ : $skipped++;
            }

            $this->reloadTables();
            $this->showBulkModal = false;
            $this->bulkRows = [];
            $this->bulkFile = null;
            session()->flash('ok', "CÃƒÂ³digos aplicados. Actualizados: {$updated}. Omitidos: {$skipped}.");
            $this->dispatch('table-code-saved');
        }

    public function parseVotes()
    {
        $this->validate([
            'votesFile' => 'required|file|mimes:xlsx,xls,csv',
            'votesSheet' => 'nullable|integer|min:0',
        ], [], [
            'votesFile' => 'archivo',
            'votesSheet' => 'indice de hoja',
        ]);

        $path = $this->votesFile->getRealPath();
        if (!$path || !is_file($path)) {
            Storage::disk('local')->makeDirectory('tmp');
            $stored = $this->votesFile->store('tmp', 'local');
            $path = storage_path('app/' . $stored);
        }
        if (!$path || !is_file($path)) {
            session()->flash('error', 'No se pudo acceder al archivo de votos.');
            return;
        }

        $spreadsheet = IOFactory::load($path);
        $sheetIndex = max(0, min($spreadsheet->getSheetCount() - 1, (int) $this->votesSheet));
        $sheet = $spreadsheet->getSheet($sheetIndex);

        $highestRow = $sheet->getHighestRow();
        $highestCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());

        $headers = [];
        for ($c = 1; $c <= $highestCol; $c++) {
            $headers[$c] = Str::of($sheet->getCellByColumnAndRow($c, 1)->getValue())->lower()->trim()->toString();
        }

        $findCol = function (array $names) use ($headers) {
            foreach ($names as $name) {
                $needle = Str::of($name)->lower()->trim()->toString();
                foreach ($headers as $idx => $header) {
                    if ($header === $needle) {
                        return $idx;
                    }
                }
            }
            return null;
        };

        $colCode = $findCol(['code', 'codigo', 'codigo_mesa']);
        $colPrecinct = $findCol(['recinto', 'precinct', 'nombre_recinto']);
        $colTableNumber = $findCol(['mesa', 'table', 'table_number', 'numero', 'nro']);

        if (!$colCode && !$colTableNumber) {
            session()->flash('error', 'El archivo debe incluir codigo o mesa para ubicar la mesa.');
            return;
        }

        $precinctIds = $this->filteredQuery()->pluck('id');
        $tables = Table::with('electoralPrecinct.municipality.province')
            ->when($precinctIds->count() > 0, fn($q) => $q->whereIn('electoral_precinct_id', $precinctIds))
            ->get();

        $tablesByCode = $tables->filter(fn($t) => $t->code)->keyBy(fn($t) => Str::of($t->code)->lower()->trim()->toString());
        $tablesByPrecinct = $tables->groupBy(fn($t) => Str::of(optional($t->electoralPrecinct)->name)->lower()->trim()->toString())
            ->map(function ($group) {
                return $group->keyBy(fn($t) => Str::of($t->table_number)->lower()->trim()->toString());
            });

            // Alcaldias: normalizamos cualquier cabecera al esquema first_round_*.
            $alcaldiasCols = [];
            for ($i = 1; $i <= 10; $i++) {
                $alcaldiasCols["first_round_candidate{$i}_votes"] = $findCol([
                    "first_round_candidate{$i}_votes",
                    "candidate{$i}_votes",
                    "candidate{$i}",
                    "candidato{$i}",
                    "candidato {$i}",
                ]);
            }
            $alcaldiasCols['first_round_valid_votes'] = $findCol([
                'first_round_valid_votes',
                'valid_votes',
                'votosvalidos',
                'voto valido',
                'votos validos',
                'votovalido',
            ]);
            $alcaldiasCols['first_round_blank_votes'] = $findCol([
                'first_round_blank_votes',
                'first_round_blanck_votes',
                'blank_votes',
                'votosblancos',
                'voto blanco',
                'votos blancos',
                'votoblanco',
            ]);
            $alcaldiasCols['first_round_null_votes'] = $findCol([
                'first_round_null_votes',
                'null_votes',
                'votosnulos',
                'voto nulo',
                'votos nulos',
                'votonulo',
            ]);

        $rows = [];
        for ($row = 2; $row <= $highestRow; $row++) {
            $codeVal = $colCode ? $this->cleanExcelString($sheet->getCellByColumnAndRow($colCode, $row)->getValue()) : '';
            $precinctVal = $colPrecinct ? $this->cleanExcelString($sheet->getCellByColumnAndRow($colPrecinct, $row)->getValue()) : '';
            $tableNumVal = $colTableNumber ? $this->cleanExcelString($sheet->getCellByColumnAndRow($colTableNumber, $row)->getValue()) : '';

            if ($codeVal === '' && $tableNumVal === '') {
                continue;
            }

            $table = null;
            if ($codeVal !== '') {
                $key = Str::of($codeVal)->lower()->trim()->toString();
                $table = $tablesByCode->get($key);
            }
            if (!$table && $precinctVal !== '' && $tableNumVal !== '') {
                $pKey = Str::of($precinctVal)->lower()->trim()->toString();
                $tKey = Str::of($tableNumVal)->lower()->trim()->toString();
                if ($tablesByPrecinct->has($pKey) && $tablesByPrecinct[$pKey]->has($tKey)) {
                    $table = $tablesByPrecinct[$pKey][$tKey];
                }
            }

                $payload = [];

                foreach ($alcaldiasCols as $field => $colIdx) {
                    if ($colIdx === null) continue;
                    $val = $sheet->getCellByColumnAndRow($colIdx, $row)->getValue();
                    if ($val === null || $val === '') continue;
                    $payload[$field] = (int) $val;
                }

                if (empty($payload)) {
                    continue;
                }

                $rows[] = [
                    'precinct' => $table ? optional($table->electoralPrecinct)->name : $precinctVal,
                    'municipality' => $table ? optional($table->electoralPrecinct->municipality ?? null)->name : null,
                    'province' => $table ? optional($table->electoralPrecinct->municipality->province ?? null)->name : null,
                    'code' => $codeVal,
                    'table_number' => $table?->table_number ?? $tableNumVal,
                'found' => (bool) $table,
                'table_id' => $table?->id,
                'columns' => $payload,
            ];
        }

        if (empty($rows)) {
            session()->flash('error', 'No se encontraron filas validas en el archivo de votos.');
            return;
        }

        $this->votesPreview = $this->sanitizePreview($rows);
        $this->showVotesModal = true;
        session()->flash('ok', 'Archivo de votos cargado. Revisa la previsualizacion.');
    }

        public function applyVotes()
        {
            if (empty($this->votesPreview)) {
                session()->flash('error', 'No hay datos de votos para aplicar. Carga un Excel primero.');
                return;
        }

        $updated = 0;
        $skipped = 0;
            foreach ($this->votesPreview as $row) {
                if (empty($row['found']) || empty($row['table_id']) || empty($row['columns'])) {
                    $skipped++;
                    continue;
                }
                $record = ElectoralRecord::firstOrCreate(
                    ['table_id' => $row['table_id']],
                    [
                        'code' => $row['code'] ?? null,
                        'image' => '',
                        'slug' => (string) Str::uuid(),
                    ]
                );
                if (empty($record->slug)) {
                    $record->slug = (string) Str::uuid();
                }
                if ($record->image === null) {
                    $record->image = '';
                }
                $record->forceFill($row['columns'])->save();
                $updated++;
            }

            $this->showVotesModal = false;
            $this->votesPreview = [];
            $this->votesFile = null;
        session()->flash('ok', "Votos aplicados. Actualizados: {$updated}. Omitidos: {$skipped}.");
        $this->dispatch('table-code-saved');
    }

    private function sanitizePreview(array $rows): array
    {
        return collect($rows)->map(function ($row) {
            foreach (['precinct','municipality','province','code','table_number'] as $key) {
                $row[$key] = $this->cleanExcelString($row[$key] ?? '');
            }
            return $row;
        })->all();
    }
}
