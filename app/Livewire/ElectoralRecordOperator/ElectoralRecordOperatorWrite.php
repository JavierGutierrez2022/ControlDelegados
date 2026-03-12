<?php

namespace App\Livewire\ElectoralRecordOperator;

use App\Models\ElectoralRecord;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use LivewireUI\Modal\ModalComponent;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ElectoralRecordOperatorWrite extends ModalComponent
{
    use LivewireAlert;

    public $electoralRecord;
    public $province;
    public $municipality;
    public $electoralPrecinct;
    public $table;

    // Datos del acta
    public $code;
    public $qualified_electors;
    public $ballots_in_departmental_amphora;
    public $departmental_unused_ballots;

    // Solo 2 candidatos
    public $candidate1_votes = 0;
    public $candidate2_votes = 0;

    // Derivados + otros
    public $blank_votes = 0;
    public $null_votes  = 0;

    public $observed = false;

    public static function modalMaxWidth(): string { return '7xl'; }
    public static function closeModalOnClickAway(): bool { return false; }
    public static function closeModalOnEscape(): bool { return true; }
    public static function destroyOnClose(): bool { return true; }

    public function mount($electoralRecordId)
    {
        $this->electoralRecord = ElectoralRecord::findOrFail($electoralRecordId);

        $this->table            = $this->electoralRecord->table;
        $this->electoralPrecinct= $this->table->electoral_precinct;
        $this->municipality     = $this->electoralPrecinct->municipality;
        $this->province         = $this->municipality->province;

        // Cargar valores previos si existen
        $this->code                           = $this->electoralRecord->code;
        $this->qualified_electors             = $this->electoralRecord->qualified_electors;
        $this->ballots_in_departmental_amphora= $this->electoralRecord->ballots_in_departmental_amphora;
        $this->departmental_unused_ballots    = $this->electoralRecord->departmental_unused_ballots;

        $this->candidate1_votes               = $this->electoralRecord->candidate1_votes ?? 0;
        $this->candidate2_votes               = $this->electoralRecord->candidate2_votes ?? 0;
        $this->blank_votes                    = $this->electoralRecord->blank_votes ?? 0;
        $this->null_votes                     = $this->electoralRecord->null_votes ?? 0;

        $this->observed = (bool)($this->electoralRecord->observed ?? false);
    }

    public function getValidVotesProperty()
    {
        return (int)($this->candidate1_votes ?? 0) + (int)($this->candidate2_votes ?? 0);
    }

    public function rules()
    {
        return [
            'code' => [
                'required',
                Rule::unique('electoral_records', 'code')->ignore($this->electoralRecord->id),
            ],
            'qualified_electors' => ['required','integer','min:1'],
            'ballots_in_departmental_amphora' => ['required','integer','min:1'],
            'departmental_unused_ballots' => ['required','integer','min:0'],

            'candidate1_votes' => ['required','integer','min:0'],
            'candidate2_votes' => ['required','integer','min:0'],
            'blank_votes'      => ['required','integer','min:0'],
            'null_votes'       => ['required','integer','min:0'],

            'observed' => ['boolean'],
        ];
    }

    protected $messages = [
        'code.required' => 'ESTE CAMPO ES REQUERIDO',
        'code.unique'   => 'EL CÓDIGO DE MESA YA EXISTE',

        'qualified_electors.required' => 'ESTE CAMPO ES REQUERIDO',
        'qualified_electors.integer'  => 'INGRESAR SOLO NÚMEROS',
        'qualified_electors.min'      => 'DEBE SER MAYOR A CERO',

        'ballots_in_departmental_amphora.required' => 'ESTE CAMPO ES REQUERIDO',
        'ballots_in_departmental_amphora.integer'  => 'INGRESAR SOLO NÚMEROS',
        'ballots_in_departmental_amphora.min'      => 'DEBE SER MAYOR A CERO',

        'departmental_unused_ballots.required' => 'ESTE CAMPO ES REQUERIDO',
        'departmental_unused_ballots.integer'  => 'INGRESAR SOLO NÚMEROS',
        'departmental_unused_ballots.min'      => 'DEBE SER MAYOR O IGUAL A CERO',

        'candidate1_votes.required' => 'ESTE CAMPO ES REQUERIDO',
        'candidate1_votes.integer'  => 'INGRESAR SOLO NÚMEROS',
        'candidate1_votes.min'      => 'DEBE SER MAYOR O IGUAL A CERO',

        'candidate2_votes.required' => 'ESTE CAMPO ES REQUERIDO',
        'candidate2_votes.integer'  => 'INGRESAR SOLO NÚMEROS',
        'candidate2_votes.min'      => 'DEBE SER MAYOR O IGUAL A CERO',

        'blank_votes.required' => 'ESTE CAMPO ES REQUERIDO',
        'blank_votes.integer'  => 'INGRESAR SOLO NÚMEROS',
        'blank_votes.min'      => 'DEBE SER MAYOR O IGUAL A CERO',

        'null_votes.required' => 'ESTE CAMPO ES REQUERIDO',
        'null_votes.integer'  => 'INGRESAR SOLO NÚMEROS',
        'null_votes.min'      => 'DEBE SER MAYOR O IGUAL A CERO',
    ];

    public function updated($field)
    {
        // Normaliza a enteros >= 0
        foreach ([
            'candidate1_votes','candidate2_votes','blank_votes','null_votes',
            'qualified_electors','ballots_in_departmental_amphora','departmental_unused_ballots'
        ] as $f) {
            if ($this->$f !== null && $this->$f !== '') {
                $this->$f = max(0, (int)$this->$f);
            }
        }
    }

    public function save()
    {
        $this->validate();

        $valid = $this->validVotes;
        $sum   = $valid + (int)$this->blank_votes + (int)$this->null_votes;

        // 1) Control principal: válidos + blancos + nulos = papeletas en ánfora
        if ((int)$sum !== (int)$this->ballots_in_departmental_amphora) {
            throw ValidationException::withMessages([
                'ballots_in_departmental_amphora' => "La suma (Válidos + Blancos + Nulos = {$sum}) debe ser igual a Papeletas en Ánfora Dptal. ({$this->ballots_in_departmental_amphora}).",
            ]);
        }

        // 2) Control adicional (lo tenías): ánfora + sin usar = habilitados
        if ((int)$this->ballots_in_departmental_amphora + (int)$this->departmental_unused_ballots !== (int)$this->qualified_electors) {
            throw ValidationException::withMessages([
                'qualified_electors' => "Papeletas en Ánfora ({$this->ballots_in_departmental_amphora}) + Sin Usar ({$this->departmental_unused_ballots}) debe ser igual a Electores Habilitados ({$this->qualified_electors}).",
            ]);
        }

        $this->electoralRecord->update([
            'code' => $this->code,
            'qualified_electors' => (int)$this->qualified_electors,
            'ballots_in_departmental_amphora' => (int)$this->ballots_in_departmental_amphora,
            'departmental_unused_ballots' => (int)$this->departmental_unused_ballots,

            'candidate1_votes' => (int)$this->candidate1_votes,
            'candidate2_votes' => (int)$this->candidate2_votes,
            'valid_votes'      => (int)$valid, // guardamos la suma
            'blank_votes'      => (int)$this->blank_votes,
            'null_votes'       => (int)$this->null_votes,

            'observed' => (bool)$this->observed,
            'fill'     => true,
        ]);

        $this->closeModal();
        $this->dispatch('pg:eventRefresh-ElectoralRecordOperator');
    }

    public function change()
    {
        $this->electoralRecord->update(['fill' => false]);
        $this->closeModal();
        $this->dispatch('pg:eventRefresh-ElectoralRecordOperator');
    }

    public function render()
    {
        return view('livewire.electoral-record-operator.electoral-record-operator-write');
    }
}
