<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CoordsExtractor extends Component
{
    use WithFileUploads;

    public $file; // xlsx/xls/csv
    public array $rows = []; // filas parseadas listas para mostrar
    public int $sheet = 0;

    protected $rules = [
        'file' => 'required|file|mimes:xlsx,xls,csv',
        'sheet' => 'nullable|integer|min:0',
    ];

    public function render()
    {
        return view('livewire.admin.coords-extractor')->layout('layouts.app');
    }

    public function parse()
    {
        $this->validate();

        // Intento 1: guardar en storage/app/tmp y leer desde ahí
        Storage::disk('local')->makeDirectory('tmp');
        $path = $this->file->storeAs('tmp', 'coords_upload_'.time().'.'.$this->file->getClientOriginalExtension(), 'local');
        $full = storage_path('app/'.$path);

        if (!is_file($full)) {
            // Fallback: leer directamente desde el archivo temporal de Livewire
            $full = $this->file->getRealPath();
        }

        if (!$full || !is_file($full)) {
            session()->flash('error', 'No se pudo acceder al archivo subido. Intente nuevamente.');
            return;
        }

        $spread = IOFactory::load($full);
        // Convertimos a índice cero-basado para PhpSpreadsheet.
        $sheetCount = $spread->getSheetCount();
        $requested = (int) $this->sheet; // el usuario puede poner 0 (primera) o 1..N
        $index = $requested <= 0 ? 0 : $requested - 1;
        if ($index < 0 || $index > $sheetCount - 1) {
            // fuera de rango: usar la primera hoja y avisar
            $index = 0;
            session()->flash('error', "Índice de hoja fuera de rango. Se usó la hoja 1 de {$sheetCount} disponible(s).");
        }
        $sheet = $spread->getSheet($index);

        $highestRow = $sheet->getHighestRow();
        $highestCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());

        // Normalizador (lower + sin acentos + trim)
        $norm = function($v){
            $v = Str::ascii((string)$v);
            return Str::of($v)->lower()->trim()->toString();
        };

        // Detectar fila de cabecera escaneando primeras 10 filas
        $headerRow = 1; $bestScore = -1; $bestHeaders = [];
        $needles = ['provincia','municipio','asiento electoral','recinto','link'];
        for ($rScan = 1; $rScan <= min(10, $highestRow); $rScan++) {
            $tmp = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $tmp[$c] = $norm($sheet->getCellByColumnAndRow($c, $rScan)->getValue());
            }
            $score = 0;
            foreach ($needles as $n) { if (in_array($n, $tmp, true)) $score++; }
            if ($score > $bestScore) { $bestScore = $score; $headerRow = $rScan; $bestHeaders = $tmp; }
        }

        // Cabeceras definitivas
        $headers = $bestHeaders ?: [];

        $findCol = function(array $cands) use ($headers, $norm) {
            foreach ($cands as $cand) {
                $candN = $norm($cand);
                foreach ($headers as $i=>$h) {
                    if ($h === $candN) return $i;
                }
            }
            return null;
        };

        $colProvince = $findCol(['provincia','province']);
        $colMunicipality = $findCol(['municipio','municipality']);
        $colSeat = $findCol(['asiento electoral','electoral_seat','asiento']);
        $colPrecinct = $findCol(['recinto','precinct','nombre recinto','recinto electoral']);
        $colLink = $findCol(['link','enlace','url']);

        $rows = [];
        $startRow = $headerRow + 1;
        for ($r = $startRow; $r <= $highestRow; $r++) {
            $province = $colProvince ? trim((string) $sheet->getCellByColumnAndRow($colProvince, $r)->getFormattedValue()) : '';
            $municipality = $colMunicipality ? trim((string) $sheet->getCellByColumnAndRow($colMunicipality, $r)->getFormattedValue()) : '';
            $seat = $colSeat ? trim((string) $sheet->getCellByColumnAndRow($colSeat, $r)->getFormattedValue()) : '';
            $precinct = $colPrecinct ? trim((string) $sheet->getCellByColumnAndRow($colPrecinct, $r)->getFormattedValue()) : '';

            $url = '';
            if ($colLink) {
                $url = (string) $sheet->getCellByColumnAndRow($colLink, $r)->getHyperlink()->getUrl();
                if ($url === '') $url = (string) $sheet->getCellByColumnAndRow($colLink, $r)->getValue();
            }
            if (!$url && $colPrecinct) {
                $cell = $sheet->getCellByColumnAndRow($colPrecinct, $r);
                $url = (string) $cell->getHyperlink()->getUrl();
            }

            if ($province.$municipality.$seat.$precinct === '' && $url === '') continue; // fila vacía

            [$lat,$lng] = $this->extractCoords($url) ?? [null,null];

            // Intento de emparejar con BD por municipio + recinto (case-insensitive)
            $precinctId = null;
            if ($municipality && $precinct) {
                $precinctId = DB::table('electoral_precincts as ep')
                    ->join('municipalities as m', 'm.id', '=', 'ep.municipality_id')
                    ->whereRaw('LOWER(m.name) = ?', [Str::lower($municipality)])
                    ->whereRaw('LOWER(ep.name) = ?', [Str::lower($precinct)])
                    ->value('ep.id');
            }

            $rows[] = [
                'province' => $province,
                'municipality' => $municipality,
                'electoral_seat' => $seat,
                'precinct' => $precinct,
                'latitude' => $lat,
                'longitude' => $lng,
                'source_url' => $url,
                'precinct_id' => $precinctId,
            ];
        }

        $this->rows = $rows;
        session()->flash('ok', 'Archivo procesado: '.count($rows).' filas. (Cabeceras detectadas en la fila '.$headerRow.')');
    }

    public function exportCsv()
    {
        $rows = collect($this->rows);
        if ($rows->isEmpty()) {
            session()->flash('error', 'No hay datos para exportar. Cargue un Excel primero.');
            return;
        }

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="coords_recintos.csv"',
        ];

        return response()->stream(function() use ($rows) {
            $out = fopen('php://output','w');
            fputcsv($out, ['precinct_id','province','municipality','electoral_seat','precinct','latitude','longitude','source_url']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['precinct_id'], $r['province'], $r['municipality'], $r['electoral_seat'],
                    $r['precinct'], $r['latitude'], $r['longitude'], $r['source_url']
                ]);
            }
            fclose($out);
        }, 200, $headers);
    }

    public function updateDb()
    {
        $rows = collect($this->rows);
        if ($rows->isEmpty()) {
            session()->flash('error', 'No hay datos para actualizar. Procese un Excel primero.');
            return;
        }

        // Filas válidas: con precinct_id y coordenadas numéricas
        $valid = $rows->filter(function ($r) {
            return !empty($r['precinct_id']) && is_numeric($r['latitude'] ?? null) && is_numeric($r['longitude'] ?? null);
        });

        if ($valid->isEmpty()) {
            session()->flash('error', 'No hay filas con precinct_id y coordenadas válidas.');
            return;
        }

        $updated = 0; $skipped = 0;
        DB::transaction(function () use ($valid, &$updated, &$skipped) {
            foreach ($valid as $r) {
                $lat = (float) $r['latitude'];
                $lng = (float) $r['longitude'];
                $id  = (int) $r['precinct_id'];

                $aff = DB::table('electoral_precincts')
                    ->where('id', $id)
                    ->update([
                        'latitude' => $lat,
                        'longitude' => $lng,
                        'updated_at' => now(),
                    ]);

                if ($aff > 0) { $updated++; } else { $skipped++; }
            }
        });

        session()->flash('ok', "Actualización completada. Registros actualizados: {$updated}. Omitidos: {$skipped}.");
    }

    private function extractCoords(?string $url): ?array
    {
        if (!$url) return null;
        if (preg_match('/@\s*([+-]?\d+(?:\.\d+)?),\s*([+-]?\d+(?:\.\d+)?)/', $url, $m)) return [ (float)$m[1], (float)$m[2] ];
        if (preg_match('/[?&](?:q|ll)=\s*([+-]?\d+(?:\.\d+)?),\s*([+-]?\d+(?:\.\d+)?)/', $url, $m)) return [ (float)$m[1], (float)$m[2] ];
        if (preg_match('#/place/\s*([+-]?\d+(?:\.\d+)?),\s*([+-]?\d+(?:\.\d+)?)#', $url, $m)) return [ (float)$m[1], (float)$m[2] ];
        if (preg_match('/[?&]mlat=([+-]?\d+(?:\.\d+)?).*?[&]mlon=([+-]?\d+(?:\.\d+)?)/', $url, $m)) return [ (float)$m[1], (float)$m[2] ];
        if (preg_match('#\#map=\d+/([+-]?\d+(?:\.\d+)?)/([+-]?\d+(?:\.\d+)?)#', $url, $m)) return [ (float)$m[1], (float)$m[2] ];
        if (preg_match('/([+-]?\d+(?:\.\d+)?),\s*([+-]?\d+(?:\.\d+)?)/', $url, $m)) return [ (float)$m[1], (float)$m[2] ];
        return null;
    }
}
