<?php

namespace App\Imports;

use App\Models\Department;
use App\Models\Province;
use App\Models\Municipality;
use App\Models\ElectoralPrecinct;
use App\Models\Table;
use App\Models\ElectoralRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ElectoralPrecinctsImport implements ToCollection, WithHeadingRow
{
    public function __construct(
        protected bool $safeDelete = true // no eliminar mesas con acta
    ) {}

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                // Normaliza claves
                $precinctId     = trim((string)($row['precinct_id'] ?? ''));
                $slug           = trim((string)($row['slug'] ?? ''));
                $deptName       = trim((string)($row['department_name'] ?? ''));
                $provName       = trim((string)($row['province_name'] ?? ''));
                $munName        = trim((string)($row['municipality_name'] ?? ''));
                $precinctName   = trim((string)($row['precinct_name'] ?? $row['name'] ?? ''));
                $enabled        = (int)($row['habilitados'] ?? 0);
                $disabled       = (int)($row['deshabilitados'] ?? 0);
                $mesasExcel     = (int)($row['cantidad_mesas'] ?? $row['tables'] ?? 0);

                // 1) Intento por ID
                $precinct = null;
                if ($precinctId !== '') {
                    $precinct = ElectoralPrecinct::find($precinctId);
                }

                // 2) Intento por slug
                if (!$precinct && $slug !== '') {
                    $precinct = ElectoralPrecinct::where('slug', $slug)->first();
                }

                // 3) Intento por composite de nombres (dept/prov/mun/recinto)
                if (!$precinct && $deptName && $provName && $munName && $precinctName) {
                    $department = Department::firstOrCreate(
                        ['name' => $deptName],
                        ['slug' => Str::slug($deptName)]
                    );

                    $province = Province::firstOrCreate(
                        ['name' => $provName, 'department_id' => $department->id],
                        ['slug' => Str::slug($provName)]
                    );

                    $municipality = Municipality::firstOrCreate(
                        ['name' => $munName, 'province_id' => $province->id],
                        ['slug' => Str::slug($munName)]
                    );

                    $precinct = ElectoralPrecinct::where('municipality_id', $municipality->id)
                        ->where('name', $precinctName)
                        ->first();

                    // Si no existe, créalo (con NUEVO id)
                    if (!$precinct) {
                        $precinct = ElectoralPrecinct::create([
                            'municipality_id' => $municipality->id,
                            'name'            => $precinctName,
                            'address'         => $row['address'] ?? null,
                            'electoral_seat'  => $row['electoral_seat'] ?? null,
                            'enabled'         => $enabled,
                            'disabled'        => $disabled,
                            'state'           => 'ACTIVO',
                            'slug'            => $slug ?: Str::slug("{$precinctName}-{$municipality->id}-".Str::uuid()),
                            'table'           => 0,
                        ]);
                    }
                }

                // Si a esta altura no hay precinct, no podemos seguir con esta fila
                if (!$precinct) {
                    // Podrías loguear o coleccionar errores
                    continue;
                }

                // Si venía nombre en Excel y cambió, ACTUALIZAR nombre (no crear otro)
                if ($precinctName && $precinct->name !== $precinctName) {
                    $precinct->name = $precinctName;
                }

                // Actualiza cantidades
                $precinct->enabled  = $enabled;
                $precinct->disabled = $disabled;

                // Sincroniza cantidad de mesas (columna "table")
                $currentCount = (int) $precinct->table;
                $targetCount  = max(0, $mesasExcel);

                $precinct->table = $targetCount; // reflejo del Excel
                $precinct->save();                // << NUNCA cambia el id

                // ====== Sincronía de tablas físicas ======
                // Listado actual de mesas del recinto
                $currentTables = Table::where('electoral_precinct_id', $precinct->id)
                    ->orderBy('table_number')
                    ->get();

                $currentN = $currentTables->count();

                if ($targetCount > $currentN) {
                    // Crear faltantes
                    // Descubre el máximo para continuar numeración
                    $last = (int) $currentTables->max('table_number');
                    for ($i = $currentN + 1; $i <= $targetCount; $i++) {
                        $num  = str_pad((string)($last + ($i - $currentN)), 3, '0', STR_PAD_LEFT);
                        $base = Str::slug("mesa-{$num}");
                        $slugMesa = $base;
                        $k = 1;
                        while (Table::where('electoral_precinct_id', $precinct->id)->where('slug', $slugMesa)->exists()) {
                            $slugMesa = "{$base}-{$k}";
                            $k++;
                        }
                        Table::create([
                            'electoral_precinct_id' => $precinct->id,
                            'table_number'          => $num,
                            'code'                  => null,
                            'state'                 => 'ACTIVO',
                            'slug'                  => $slugMesa,
                        ]);
                    }
                } elseif ($targetCount < $currentN) {
                    // Eliminar sobrantes (desde el final)
                    $toDelete = $currentTables->sortByDesc('table_number')
                        ->take($currentN - $targetCount);

                    foreach ($toDelete as $mesa) {
                        if ($this->safeDelete) {
                            $hasActa = ElectoralRecord::where('table_id', $mesa->id)->exists();
                            if ($hasActa) {
                                // en modo seguro: NO se elimina la mesa con acta
                                continue;
                            }
                        }
                        $mesa->delete();
                    }
                }
            }
        });
    }
}
