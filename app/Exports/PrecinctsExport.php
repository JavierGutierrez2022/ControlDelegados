<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class PrecinctsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    /** @var \Illuminate\Support\Collection */
    protected Collection $rows;

    /** contador para la columna N° */
    protected int $rowNumber = 0;

    public function __construct(Collection $rows)
    {
        $this->rows = $rows->values(); // asegurar índices 0..n
    }

    public function headings(): array
    {
        return [
            'N°',
            'Recinto',
            'Municipio',
            'Provincia',
            'Departamento',
            'Habilitados',
            'Deshabilitados',
            'Total',
            'Mesas (total)',
        ];
    }

    public function collection()
    {
        return $this->rows;
    }

    public function map($p): array
    {
        $this->rowNumber++;

        $total = (int)($p->enabled ?? 0) + (int)($p->disabled ?? 0);

        // “Mesas (total)” toma: columna `table` si existe, si no tables_count, si no cuenta relación
        $mesas = (int)($p->table
            ?? ($p->tables_count ?? (is_iterable($p->tables ?? null) ? count($p->tables) : 0)));

        return [
            $this->rowNumber,
            $p->name,
            optional($p->municipality)->name,
            optional(optional($p->municipality)->province)->name,
            optional(optional(optional($p->municipality)->province)->department)->name,
            (int) ($p->enabled ?? 0),
            (int) ($p->disabled ?? 0),
            $total,
            $mesas,
        ];
    }
}
