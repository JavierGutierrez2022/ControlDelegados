<?php

namespace App\Livewire\Admin;

use App\Models\ElectoralRecord;
use App\Models\Table;
use App\Models\Department;
use App\Models\Province;
use App\Models\Municipality;
use App\Models\ElectoralPrecinct;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class VoteResultsImport extends Component
{
    use WithFileUploads;

    public $file;
    public int $sheet = 0;

    // Filtros informativos
    public $departmentId = '';
    public $provinceId = '';
    public $municipalityId = '';
    public $precinctId = '';

    public $departments = [];
    public $provinces = [];
    public $municipalities = [];
    public $precincts = [];
    public $previewRows = [];
    public $showPreviewModal = false;

    protected $rules = [
        'file' => 'required|file|mimes:xlsx,xls,csv',
        'sheet' => 'nullable|integer|min:0',
    ];

    public function render()
    {
        return view('livewire.admin.vote-results-import', [
            'departments' => $this->departments,
            'provinces' => $this->provinces,
            'municipalities' => $this->municipalities,
            'precincts' => $this->precincts,
        ])->layout('layouts.app');
    }

    public function mount()
    {
        $this->departments = Department::orderBy('name')->get(['id','name']);
        $this->departmentId = Department::where('name', 'Tarija')->value('id') ?? '';
        $this->loadProvinces();
        $this->loadMunicipalities();
        $this->loadPrecincts();
        $this->sanitizeCatalogs();
    }

    public function updatedDepartmentId()
    {
        $this->provinceId = '';
        $this->municipalityId = '';
        $this->precinctId = '';
        $this->loadProvinces();
        $this->loadMunicipalities();
        $this->loadPrecincts();
        $this->sanitizeCatalogs();
    }

    public function updatedProvinceId()
    {
        $this->municipalityId = '';
        $this->precinctId = '';
        $this->loadMunicipalities();
        $this->loadPrecincts();
        $this->sanitizeCatalogs();
    }

    public function updatedMunicipalityId()
    {
        $this->precinctId = '';
        $this->loadPrecincts();
        $this->sanitizeCatalogs();
    }

    public function applyFilters()
    {
        $this->loadProvinces();
        $this->loadMunicipalities();
        $this->loadPrecincts();
        $this->sanitizeCatalogs();
    }

    private function loadProvinces()
    {
        $query = Province::query()->orderBy('name');
        if ($this->departmentId) {
            $query->where('department_id', $this->departmentId);
        }
        $this->provinces = $query->get(['id','name']);
    }

    private function loadMunicipalities()
    {
        $query = Municipality::query()->orderBy('name');
        if ($this->provinceId) {
            $query->where('province_id', $this->provinceId);
        }
        $this->municipalities = $query->get(['id','name']);
    }

    private function loadPrecincts()
    {
        $query = ElectoralPrecinct::query()->orderBy('name');
        if ($this->municipalityId) {
            $query->where('municipality_id', $this->municipalityId);
        } elseif ($this->provinceId || $this->departmentId) {
            $query->whereHas('municipality', function($q) {
                if ($this->provinceId) {
                    $q->where('province_id', $this->provinceId);
                }
                if ($this->departmentId) {
                    $q->whereHas('province', fn($p)=>$p->where('department_id',$this->departmentId));
                }
            });
        }
        $this->precincts = $query->get(['id','name']);
    }

    private function sanitizeCatalogs()
    {
        $this->departments = collect($this->departments)->map(function ($d) {
            $d->name = $this->cleanString($d->name);
            return $d;
        });
        $this->provinces = collect($this->provinces)->map(function ($p) {
            $p->name = $this->cleanString($p->name);
            return $p;
        });
        $this->municipalities = collect($this->municipalities)->map(function ($m) {
            $m->name = $this->cleanString($m->name);
            return $m;
        });
        $this->precincts = collect($this->precincts)->map(function ($r) {
            $r->name = $this->cleanString($r->name);
            return $r;
        });
    }

    public function import()
    {
        $this->validate();

        Storage::disk('local')->makeDirectory('tmp');
        $stored = $this->file->storeAs('tmp', 'votes_upload_'.time().'.'.$this->file->getClientOriginalExtension(), 'local');
        $path = storage_path('app/'.$stored);
        if (!is_file($path)) {
            $path = $this->file->getRealPath();
        }
        if (!$path || !is_file($path)) {
            session()->flash('error', 'No se pudo leer el archivo.');
            return;
        }

        $spreadsheet = IOFactory::load($path);
        $sheetIndex = max(0, min($spreadsheet->getSheetCount()-1, (int)$this->sheet));
        $sheet = $spreadsheet->getSheet($sheetIndex);

        $highestRow = $sheet->getHighestRow();
        $highestCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());

        $headers = [];
        for ($c=1; $c <= $highestCol; $c++) {
            $headers[$c] = Str::of($sheet->getCellByColumnAndRow($c,1)->getValue())->lower()->trim()->toString();
        }

        $map = function(array $candidates) use ($headers) {
            foreach ($candidates as $candidate) {
                foreach ($headers as $idx => $header) {
                    if ($header === Str::of($candidate)->lower()->trim()->toString()) {
                        return $idx;
                    }
                }
            }
            return null;
        };

        $colTableId = $map(['table_id','id_mesa']);
        $colCode = $map(['code','codigo','codigo_mesa']);
        $colPrecinctName = $map(['recinto','precinct','nombre_recinto']);
        $colTableNumber = $map(['mesa','table','table_number','numero','nro']);

        if (!$colTableId && !$colCode && (!$colPrecinctName || !$colTableNumber)) {
            session()->flash('error', 'El archivo debe incluir table_id, code o recinto+mesa para ubicar la mesa.');
            return;
        }

        // Alcaldias: toda importacion se normaliza a columnas de primera vuelta.
        $columnSynonyms = [
            'first_round_candidate1_votes' => ['first_round_candidate1_votes', 'candidate1_votes', 'candidato1', 'candidato 1', 'candidate1'],
            'first_round_candidate2_votes' => ['first_round_candidate2_votes', 'candidate2_votes', 'candidato2', 'candidato 2', 'candidate2'],
            'first_round_candidate3_votes' => ['first_round_candidate3_votes', 'candidate3_votes', 'candidato3', 'candidato 3', 'candidate3'],
            'first_round_candidate4_votes' => ['first_round_candidate4_votes', 'candidate4_votes', 'candidato4', 'candidato 4', 'candidate4'],
            'first_round_candidate5_votes' => ['first_round_candidate5_votes', 'candidate5_votes', 'candidato5', 'candidato 5', 'candidate5'],
            'first_round_candidate6_votes' => ['first_round_candidate6_votes', 'candidate6_votes', 'candidato6', 'candidato 6', 'candidate6'],
            'first_round_candidate7_votes' => ['first_round_candidate7_votes', 'candidate7_votes', 'candidato7', 'candidato 7', 'candidate7'],
            'first_round_candidate8_votes' => ['first_round_candidate8_votes', 'candidate8_votes', 'candidato8', 'candidato 8', 'candidate8'],
            'first_round_candidate9_votes' => ['first_round_candidate9_votes', 'candidate9_votes', 'candidato9', 'candidato 9', 'candidate9'],
            'first_round_candidate10_votes' => ['first_round_candidate10_votes', 'candidate10_votes', 'candidato10', 'candidato 10', 'candidate10'],
            'first_round_valid_votes' => ['first_round_valid_votes', 'valid_votes', 'votovalido', 'voto valido', 'votos validos', 'votos_validos'],
            'first_round_blank_votes' => ['first_round_blank_votes', 'blank_votes', 'votoblanco', 'voto blanco', 'votos blancos', 'votos_blancos', 'first_round_blanck_votes'],
            'first_round_null_votes'  => ['first_round_null_votes', 'null_votes', 'votonulo', 'voto nulo', 'votos nulos', 'votos_nulos'],
        ];

        $colIndex = [];
        foreach ($columnSynonyms as $column => $synonyms) {
            $candidates = [$column, Str::replace('_', ' ', $column), ...$synonyms];
            $colIndex[$column] = $map($candidates);
        }

        // Filtrar tablas permitidas segun los selects
        $tableQuery = Table::query()->with('electoralPrecinct.municipality.province');
        if ($this->precinctId) {
            $tableQuery->where('electoral_precinct_id', $this->precinctId);
        } elseif ($this->municipalityId) {
            $tableQuery->whereHas('electoralPrecinct', fn($q)=>$q->where('municipality_id',$this->municipalityId));
        } elseif ($this->provinceId) {
            $tableQuery->whereHas('electoralPrecinct.municipality', fn($q)=>$q->where('province_id',$this->provinceId));
        } elseif ($this->departmentId) {
            $tableQuery->whereHas('electoralPrecinct.municipality.province', fn($q)=>$q->where('department_id',$this->departmentId));
        }
        $allowedTables = $tableQuery->get();
        $allowedById = $allowedTables->keyBy('id');
        $allowedByCode = $allowedTables->filter(fn($t)=>$t->code)->keyBy(fn($t)=>Str::of($t->code)->lower()->trim()->toString());
        $allowedByPrecinct = $allowedTables->groupBy(function($t){
            return Str::of(optional($t->electoralPrecinct)->name)->lower()->trim()->toString();
        })->map(function($group){
            return $group->keyBy(function($t){
                return Str::of($t->table_number)->lower()->trim()->toString();
            });
        });

        $updated = 0;
        $this->previewRows = [];
        $this->showPreviewModal = false;
        for ($row=2; $row <= $highestRow; $row++) {
            $tableIdVal = $colTableId ? $sheet->getCellByColumnAndRow($colTableId, $row)->getValue() : null;
            $codeVal = $colCode ? $sheet->getCellByColumnAndRow($colCode, $row)->getValue() : null;
            $precinctVal = $colPrecinctName ? $sheet->getCellByColumnAndRow($colPrecinctName, $row)->getValue() : null;
            $tableNumVal = $colTableNumber ? $sheet->getCellByColumnAndRow($colTableNumber, $row)->getValue() : null;

            $table = null;
            if ($tableIdVal && $allowedById->has((int)$tableIdVal)) {
                $table = $allowedById->get((int)$tableIdVal);
            }
            if (!$table && $codeVal) {
                $normCode = Str::of($codeVal)->lower()->trim()->toString();
                if ($allowedByCode->has($normCode)) {
                    $table = $allowedByCode->get($normCode);
                }
            }
            if (!$table && $precinctVal && $tableNumVal) {
                $pKey = Str::of($precinctVal)->lower()->trim()->toString();
                $tKey = Str::of($tableNumVal)->lower()->trim()->toString();
                if ($allowedByPrecinct->has($pKey) && $allowedByPrecinct[$pKey]->has($tKey)) {
                    $table = $allowedByPrecinct[$pKey][$tKey];
                }
            }
            if (!$table) {
                continue; // fuera del filtro o no existe la mesa
            }

            $record = ElectoralRecord::where('table_id', $table->id)->first();
            if (!$record) continue;

            $payload = [];
            foreach (array_keys($columnSynonyms) as $column) {
                if (!isset($colIndex[$column])) {
                    continue;
                }
                $value = $sheet->getCellByColumnAndRow($colIndex[$column], $row)->getValue();
                if ($value === null || $value === '') continue;
                $payload[$column] = (int)$value;
            }

            if (!empty($payload)) {
                $record->forceFill($payload)->save();
                $updated++;

                $tableInfo = Table::with('electoralPrecinct.municipality.province')->find($record->table_id);
                $this->previewRows[] = [
                    'department' => $this->cleanString(optional($tableInfo->electoralPrecinct->municipality->province->department ?? null)->name),
                    'province' => $this->cleanString(optional($tableInfo->electoralPrecinct->municipality->province ?? null)->name),
                    'municipality' => $this->cleanString(optional($tableInfo->electoralPrecinct->municipality ?? null)->name),
                    'precinct' => $this->cleanString(optional($tableInfo->electoralPrecinct)->name),
                    'table_number' => $this->cleanString($tableInfo->table_number ?? ''),
                    'code' => $this->cleanString($tableInfo->code ?? ''),
                    'columns' => $payload,
                ];
            }
        }

        $this->showPreviewModal = true;

        if ($updated === 0) {
            $this->dispatch('import-error', message: 'No se encontraron mesas que coincidan con el archivo o el filtro.');
            session()->flash('error', 'No se actualizaron registros.');
        } else {
            $this->dispatch('import-success', message: "Registros actualizados: {$updated}.");
            session()->flash('ok', "Importacion completada. Registros actualizados: {$updated}.");
        }

        // Sanitizar todo el arreglo para evitar problemas de UTF-8 en la respuesta Livewire
        $this->previewRows = $this->sanitizeArray($this->previewRows);

        // Verificar que la respuesta pueda serializar; si falla, no mostramos modal y alertamos
        if (!json_encode($this->previewRows)) {
            $this->previewRows = [];
            $this->showPreviewModal = false;
            $this->dispatch('import-error', message: 'Datos procesados, pero no se pudo mostrar la previsualizacion por caracteres invalidos.');
        }
    }

    private function cleanString($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
        $value = preg_replace('/[[:cntrl:]]/', '', $value) ?? '';
        return $value;
    }

    private function sanitizeArray($data)
    {
        if (is_array($data)) {
            return collect($data)->mapWithKeys(function ($v, $k) {
                $cleanKey = is_string($k) ? $this->cleanString($k) : $k;
                return [$cleanKey => $this->sanitizeArray($v)];
            })->all();
        }
        if (is_string($data)) {
            return $this->cleanString($data);
        }
        return $data;
    }
}
