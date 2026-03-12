<?php

namespace App\Exports;

use Illuminate\Database\Query\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ElectoralRecordsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        protected ?int $provinceId = null,
        protected ?int $municipalityId = null
    ) {}

    public function query()
    {
        // Mismo query base que usas para el CSV
        return \App\Models\ElectoralRecord::query()
            ->join('tables', 'electoral_records.table_id', '=', 'tables.id')
            ->join('electoral_precincts', 'tables.electoral_precinct_id', '=', 'electoral_precincts.id')
            ->join('municipalities', 'electoral_precincts.municipality_id', '=', 'municipalities.id')
            ->join('provinces', 'municipalities.province_id', '=', 'provinces.id')
            ->when($this->provinceId, fn($q) => $q->where('provinces.id', $this->provinceId))
            ->when($this->municipalityId, fn($q) => $q->where('municipalities.id', $this->municipalityId))
            ->select([
                'provinces.name as province',
                'municipalities.name as municipality',
                'electoral_precincts.name as precinct',
                'tables.table_number as table_number',
                'electoral_records.code',
                'electoral_records.qualified_electors',
                'electoral_records.ballots_in_departmental_amphora',
                'electoral_records.departmental_unused_ballots',
                'electoral_records.candidate1_votes',
                'electoral_records.candidate2_votes',
                'electoral_records.valid_votes',
                'electoral_records.blank_votes',
                'electoral_records.null_votes',
                'electoral_records.observed',
                'electoral_records.fill',
                'electoral_records.verified',
                'electoral_records.created_at',
            ])
            ->orderBy('provinces.name')
            ->orderBy('municipalities.name')
            ->orderBy('electoral_precincts.name')
            ->orderBy('tables.table_number');
    }

    public function headings(): array
    {
        return [
            'Provincia','Municipio','Recinto','Mesa','Código Mesa',
            'Habilitados','Papeletas Ánfora Dptal.','Sin Usar Dptal.',
            'PDC','LIBRE','Válidos','Blancos','Nulos',
            'Observado','Llenado','Verificado','Creado',
        ];
    }

    public function map($row): array
    {
        return [
            $row->province,
            $row->municipality,
            $row->precinct,
            $row->table_number,
            $row->code,
            $row->qualified_electors,
            $row->ballots_in_departmental_amphora,
            $row->departmental_unused_ballots,
            $row->candidate1_votes,
            $row->candidate2_votes,
            $row->valid_votes,
            $row->blank_votes,
            $row->null_votes,
            $row->observed ? 'SI' : 'NO',
            $row->fill ? 'SI' : 'NO',
            $row->verified ? 'SI' : 'NO',
            optional($row->created_at)->format('Y-m-d H:i:s'),
        ];
    }
}



