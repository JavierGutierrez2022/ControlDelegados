<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

abstract class FirstRoundSixCandidatesExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        protected ?int $provinceId = null,
        protected ?int $municipalityId = null
    ) {
    }

    public function query()
    {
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
                'electoral_records.first_round_candidate1_votes',
                'electoral_records.first_round_candidate2_votes',
                'electoral_records.first_round_candidate3_votes',
                'electoral_records.first_round_candidate4_votes',
                'electoral_records.first_round_candidate5_votes',
                'electoral_records.first_round_candidate6_votes',
                'electoral_records.first_round_valid_votes',
                'electoral_records.first_round_blank_votes',
                'electoral_records.first_round_null_votes',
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
            'Provincia',
            'Municipio',
            'Recinto',
            'Mesa',
            'Codigo Mesa',
            'Habilitados',
            'Papeletas Anfora Dptal.',
            'Sin Usar Dptal.',
            'Candidato 1',
            'Candidato 2',
            'Candidato 3',
            'Candidato 4',
            'Candidato 5',
            'Candidato 6',
            'Validos (1ra vuelta)',
            'Blancos (1ra vuelta)',
            'Nulos (1ra vuelta)',
            'Observado',
            'Llenado',
            'Verificado',
            'Creado',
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
            $row->first_round_candidate1_votes,
            $row->first_round_candidate2_votes,
            $row->first_round_candidate3_votes,
            $row->first_round_candidate4_votes,
            $row->first_round_candidate5_votes,
            $row->first_round_candidate6_votes,
            $row->first_round_valid_votes,
            $row->first_round_blank_votes,
            $row->first_round_null_votes,
            $row->observed ? 'SI' : 'NO',
            $row->fill ? 'SI' : 'NO',
            $row->verified ? 'SI' : 'NO',
            optional($row->created_at)->format('Y-m-d H:i:s'),
        ];
    }
}
